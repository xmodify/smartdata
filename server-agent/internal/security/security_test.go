//go:build linux

package security

import "testing"

func TestParseSecureLines(t *testing.T) {
	lines := []string{
		"Dec 23 17:00:01 vm sshd[123]: Failed password for root from 192.168.1.50 port 51234 ssh2",
		"Dec 23 17:00:02 vm sshd[123]: Failed password for invalid user admin from 192.168.1.50 port 51235 ssh2",
		"Dec 23 17:00:03 vm sshd[124]: Accepted publickey for ops from 10.0.0.5 port 44123 ssh2",
	}
	evts := ParseSecureLines(lines)
	if len(evts) != 3 {
		t.Fatalf("expected 3 events, got %d", len(evts))
	}
}

func TestParseFail2BanLines(t *testing.T) {
	lines := []string{
		"2026-12-23 17:01:00,123 fail2ban.actions [999]: NOTICE [sshd] Ban 203.0.113.99",
	}
	evts := ParseFail2BanLines(lines)
	if len(evts) != 1 || evts[0].SourceIP != "203.0.113.99" {
		t.Fatalf("unexpected events: %+v", evts)
	}
}
