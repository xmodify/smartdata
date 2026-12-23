//go:build !linux && !windows

package security

import "smartdata-agent/internal/types"

type Watcher struct{}

func NewWatcher() *Watcher { return &Watcher{} }

func (w *Watcher) Scan() []types.SecurityEvent { return nil }
