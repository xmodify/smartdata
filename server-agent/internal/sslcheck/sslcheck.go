package sslcheck

import (
	"crypto/tls"
	"math"
	"net"
	"strings"
	"time"

	"smartdata-agent/internal/types"
)

func CheckAll(domains []string) []types.SSLCheck {
	var out []types.SSLCheck
	for _, raw := range domains {
		d := strings.TrimSpace(raw)
		if d == "" {
			continue
		}
		out = append(out, CheckOne(d))
	}
	return out
}

func CheckOne(input string) types.SSLCheck {
	hostPort := input
	serverName := input
	if strings.Contains(input, ":") {
		h, _, err := net.SplitHostPort(input)
		if err == nil {
			serverName = h
		}
	} else {
		hostPort = net.JoinHostPort(input, "443")
	}

	dialer := &net.Dialer{Timeout: 5 * time.Second}
	conn, err := tls.DialWithDialer(dialer, "tcp", hostPort, &tls.Config{
		ServerName:         serverName,
		InsecureSkipVerify: false,
	})
	if err != nil {
		return types.SSLCheck{
			Domain: input,
			OK:     false,
			Error:  err.Error(),
		}
	}
	defer conn.Close()

	certs := conn.ConnectionState().PeerCertificates
	if len(certs) == 0 {
		return types.SSLCheck{
			Domain: input,
			OK:     false,
			Error:  "ไม่พบใบรับรอง SSL",
		}
	}

	leaf := certs[0]
	days := int(math.Floor(time.Until(leaf.NotAfter).Hours() / 24.0))
	return types.SSLCheck{
		Domain:        input,
		OK:            days > 0,
		DaysRemaining: &days,
		ExpiresAt:     leaf.NotAfter.Format("2006-01-02"),
		Issuer:        leaf.Issuer.CommonName,
	}
}
