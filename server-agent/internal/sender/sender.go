package sender

import (
	"bytes"
	"crypto/hmac"
	"crypto/sha256"
	"crypto/tls"
	"encoding/hex"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"strconv"
	"strings"
	"time"

	"smartdata-agent/internal/types"
)

type Client struct {
	endpoint string
	token    string
	http     *http.Client
}

func New(serverURL, token string, skipTLSVerify bool) *Client {
	tr := &http.Transport{
		TLSClientConfig: &tls.Config{InsecureSkipVerify: skipTLSVerify},
	}
	return &Client{
		endpoint: strings.TrimRight(serverURL, "/") + "/api/server-monitor/ingest",
		token:    strings.TrimSpace(token),
		http:     &http.Client{Timeout: 15 * time.Second, Transport: tr},
	}
}

func Sign(timestamp string, body []byte, token string) string {
	mac := hmac.New(sha256.New, []byte(token))
	mac.Write([]byte(timestamp))
	mac.Write([]byte("."))
	mac.Write(body)
	return hex.EncodeToString(mac.Sum(nil))
}

func (c *Client) Send(payload types.Payload) (*types.IngestResponse, error) {
	body, err := json.Marshal(payload)
	if err != nil {
		return nil, err
	}

	ts := strconv.FormatInt(time.Now().Unix(), 10)
	sig := Sign(ts, body, c.token)

	req, err := http.NewRequest(http.MethodPost, c.endpoint, bytes.NewReader(body))
	if err != nil {
		return nil, err
	}
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Accept", "application/json")
	req.Header.Set("Authorization", "Bearer "+c.token)
	req.Header.Set("X-Timestamp", ts)
	req.Header.Set("X-Signature", sig)

	resp, err := c.http.Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()

	respBody, _ := io.ReadAll(io.LimitReader(resp.Body, 64*1024))
	if resp.StatusCode < 200 || resp.StatusCode >= 300 {
		return nil, fmt.Errorf("HTTP %d: %s", resp.StatusCode, strings.TrimSpace(string(respBody)))
	}

	var out types.IngestResponse
	if err := json.Unmarshal(respBody, &out); err != nil {
		return &types.IngestResponse{OK: true}, nil
	}
	return &out, nil
}
