package main

import (
	"bufio"
	"context"
	"crypto/sha256"
	"encoding/hex"
	"errors"
	"flag"
	"fmt"
	"log"
	"net/http"
	"os"
	"os/signal"
	"path/filepath"
	"strconv"
	"strings"
	"syscall"
	"time"

	"smartdata/ai-service/internal/ctxprov"
	"smartdata/ai-service/internal/dbexec"
	"smartdata/ai-service/internal/llm"
	"smartdata/ai-service/internal/pipeline"
	"smartdata/ai-service/internal/rag"
	"smartdata/ai-service/internal/server"
)

// Version is stamped at build time via -ldflags "-X main.Version=...".
var Version = "1.1.1"

func main() {
	showVersion := flag.Bool("version", false, "Print version and exit")
	envFile := flag.String("env", "", "Optional path to .env file (defaults to ../.env or ./.env)")
	mockFlag := flag.Bool("mock-llm", false, "Use offline mock LLM (for dev/testing without GX10)")
	flag.Parse()

	if *showVersion {
		fmt.Printf("smartdata-ai %s\n", Version)
		return
	}

	loadEnvFile(*envFile)

	addr := envOr("GO_AI_LISTEN", "127.0.0.1:8090")
	internalToken := resolveInternalToken()
	laravelURL := envOr("GO_AI_LARAVEL_URL", os.Getenv("APP_URL"))
	mockMode := *mockFlag || os.Getenv("GO_AI_MOCK_LLM") == "1" || strings.EqualFold(os.Getenv("GO_AI_MOCK_LLM"), "true")

	dsns := map[string]string{
		"mysql":      buildDSN("DB_HOST", "DB_PORT", "DB_DATABASE", "DB_USERNAME", "DB_PASSWORD"),
		"hosxp":      buildDSN("DB_HOST_SLAVE1", "DB_PORT_SLAVE1", "DB_DATABASE_SLAVE1", "DB_USERNAME_SLAVE1", "DB_PASSWORD_SLAVE1"),
		"backoffice": buildDSN("DB_HOST_BACKOFFICE", "DB_PORT_BACKOFFICE", "DB_DATABASE_BACKOFFICE", "DB_USERNAME_BACKOFFICE", "DB_PASSWORD_BACKOFFICE"),
	}

	pools, err := dbexec.Open(dsns, envInt("GO_AI_DB_MAX_CONNS", 12))
	if err != nil {
		log.Fatalf("database init failed: %v", err)
	}
	defer pools.Close()

	var llmClient pipeline.LLMClient
	var modelLister *llm.Client
	if mockMode {
		log.Printf("smartdata-ai %s starting in MOCK LLM mode (no GX10 required)", Version)
		llmClient = &llm.MockClient{}
	} else {
		realClient := llm.New(time.Duration(envInt("GO_AI_LLM_TIMEOUT_SEC", 180)) * time.Second)
		llmClient = realClient
		modelLister = realClient
	}

	var ragStore rag.Store
	var schemaStore rag.SchemaStore
	if mainDB := pools.DB("mysql"); mainDB != nil {
		ragStore = rag.NewMySQLStore(mainDB)
		schemaStore = rag.NewMySQLSchemaStore(mainDB)
	}

	var ctxProv ctxprov.Provider
	if strings.TrimSpace(laravelURL) != "" {
		ctxProv = ctxprov.NewHTTP(laravelURL, internalToken)
	}

	pipe := pipeline.New(llmClient, pools, ragStore, schemaStore, ctxProv, pipeline.Config{
		SQLTimeout:      time.Duration(envInt("GO_AI_SQL_TIMEOUT_SEC", 15)) * time.Second,
		DefaultLimit:    envInt("GO_AI_DEFAULT_LIMIT", 100),
		MaxLimit:        envInt("GO_AI_MAX_LIMIT", 500),
		MaxDeepInFlight: envInt("GO_AI_MAX_DEEP_CONCURRENT", 4),
		DeepWaitTimeout: time.Duration(envInt("GO_AI_DEEP_WAIT_SEC", 4)) * time.Second,
	})

	srv := &server.Server{
		Version:       Version,
		InternalToken: internalToken,
		StartedAt:     time.Now(),
		Pipeline:      pipe,
		LLMClient:     llmClient,
		ModelLister:   modelLister,
		Pools:         pools,
		MockMode:      mockMode,
	}

	httpServer := &http.Server{
		Addr:              addr,
		Handler:           srv.Handler(),
		ReadHeaderTimeout: 10 * time.Second,
	}

	go func() {
		log.Printf("smartdata-ai %s listening on http://%s (laravel=%s)", Version, addr, laravelURL)
		if err := httpServer.ListenAndServe(); err != nil && !errors.Is(err, http.ErrServerClosed) {
			log.Fatalf("http server error: %v", err)
		}
	}()

	stop := make(chan os.Signal, 1)
	signal.Notify(stop, os.Interrupt, syscall.SIGTERM)
	<-stop

	log.Println("shutting down smartdata-ai...")
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	_ = httpServer.Shutdown(ctx)
}

func buildDSN(hostKey, portKey, dbKey, userKey, passKey string) string {
	host := strings.TrimSpace(os.Getenv(hostKey))
	db := strings.TrimSpace(os.Getenv(dbKey))
	user := strings.TrimSpace(os.Getenv(userKey))
	if host == "" || db == "" || user == "" {
		return ""
	}
	port := envOr(portKey, "3306")
	pass := os.Getenv(passKey)
	return fmt.Sprintf("%s:%s@tcp(%s:%s)/%s?charset=utf8mb4&parseTime=false&timeout=5s&readTimeout=20s", user, pass, host, port, db)
}

func envOr(key, fallback string) string {
	if v := strings.TrimSpace(os.Getenv(key)); v != "" {
		return v
	}
	return fallback
}

// resolveInternalToken uses explicit GO_AI_TOKEN when set, or derives a deterministic 256-bit token
// from Laravel's APP_KEY so production servers work with zero manual token configuration.
func resolveInternalToken() string {
	if tok := strings.TrimSpace(os.Getenv("GO_AI_TOKEN")); tok != "" {
		return tok
	}
	if appKey := strings.TrimSpace(os.Getenv("APP_KEY")); appKey != "" {
		sum := sha256.Sum256([]byte("smartdata-go-ai:" + appKey))
		return hex.EncodeToString(sum[:])
	}
	return ""
}

func envInt(key string, fallback int) int {
	if v := strings.TrimSpace(os.Getenv(key)); v != "" {
		if n, err := strconv.Atoi(v); err == nil && n > 0 {
			return n
		}
	}
	return fallback
}

// loadEnvFile loads key=value pairs from .env without overriding already-set OS environment variables.
func loadEnvFile(explicit string) {
	candidates := []string{}
	if explicit != "" {
		candidates = append(candidates, explicit)
	} else {
		candidates = append(candidates, ".env", filepath.Join("..", ".env"))
	}
	for _, path := range candidates {
		f, err := os.Open(path)
		if err != nil {
			continue
		}
		sc := bufio.NewScanner(f)
		for sc.Scan() {
			line := strings.TrimSpace(sc.Text())
			if line == "" || strings.HasPrefix(line, "#") {
				continue
			}
			k, v, ok := strings.Cut(line, "=")
			if !ok {
				continue
			}
			k = strings.TrimSpace(k)
			v = strings.Trim(strings.TrimSpace(v), `"'`)
			if k != "" && os.Getenv(k) == "" {
				_ = os.Setenv(k, v)
			}
		}
		_ = f.Close()
		return
	}
}
