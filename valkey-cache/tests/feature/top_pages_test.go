package feature_test

import (
	"context"
	"testing"
	"time"

	"github.com/stretchr/testify/assert"
	"github.com/stretchr/testify/require"
	"go.laravel.com/cache"
	"go.laravel.com/db"

	"app/stats"
	"app/tests"
)

func view(t *testing.T, ctx context.Context, path string, n int) {
	t.Helper()
	for range n {
		_, err := db.Exec(ctx, "insert into page_views (path, viewed_at) values (?, ?)", path, time.Now())
		require.NoError(t, err)
	}
}

func TestTopPagesAreServedFromTheCache(t *testing.T) {
	client := tests.New(t)
	view(t, client.Context(), "/pricing", 3)
	view(t, client.Context(), "/docs", 1)

	first := client.GetJSON("/api/top-pages").AssertOK().JSON[stats.TopPages]()
	require.Len(t, first.Pages, 2)
	assert.Equal(t, stats.Page{Path: "/pricing", Views: 3}, first.Pages[0])

	// New views land in the table, but the cached answer is still fresh.
	view(t, client.Context(), "/docs", 5)
	second := client.GetJSON("/api/top-pages").AssertOK().JSON[stats.TopPages]()
	assert.Equal(t, first.Pages, second.Pages)
	assert.Equal(t, first.ComputedAt, second.ComputedAt)
}

func TestARefreshRecomputesRightAway(t *testing.T) {
	client := tests.New(t)
	view(t, client.Context(), "/pricing", 1)
	client.GetJSON("/api/top-pages").AssertOK()

	view(t, client.Context(), "/docs", 2)
	fresh := client.PostJSON("/api/top-pages/refresh", nil).AssertOK().JSON[stats.TopPages]()
	assert.Equal(t, "/docs", fresh.Pages[0].Path)
}

func TestOnlyOneRefreshRunsAtATime(t *testing.T) {
	client := tests.New(t)

	lock := cache.Lock("stats:refresh", time.Minute)
	acquired, err := lock.Acquire(client.Context())
	require.NoError(t, err)
	require.True(t, acquired)
	defer lock.Release(client.Context())

	client.PostJSON("/api/top-pages/refresh", nil).AssertStatus(409)
}

func TestRefreshesAreLimitedToFiveAMinute(t *testing.T) {
	client := tests.New(t)

	for range 5 {
		client.PostJSON("/api/top-pages/refresh", nil).AssertOK()
	}
	client.PostJSON("/api/top-pages/refresh", nil).AssertTooManyRequests()
}
