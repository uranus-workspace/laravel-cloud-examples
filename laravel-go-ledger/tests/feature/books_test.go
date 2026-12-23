package feature_test

import (
	"testing"

	"github.com/stretchr/testify/require"
	"go.laravel.com/db"
	"go.laravel.com/laraveltest"

	"app/tests"
)

type account struct {
	ID int64 `json:"id"`
}

func open(t *testing.T, client *laraveltest.Client, name, kind string) int64 {
	t.Helper()

	return client.PostJSON("/api/accounts", map[string]any{"name": name, "kind": kind, "currency": "USD"}).
		AssertCreated().JSON[account]().ID
}

func groceries(checking, food int64) map[string]any {
	return map[string]any{
		"date": "2026-12-23",
		"memo": "Groceries",
		"lines": []map[string]any{
			{"account_id": food, "amount_minor": 4250},
			{"account_id": checking, "amount_minor": -4250},
		},
	}
}

func TestAPurchaseMovesMoneyOutOfTheBank(t *testing.T) {
	client := tests.New(t)
	checking := open(t, client, "Checking", "asset")
	opening := open(t, client, "Opening balance", "equity")
	food := open(t, client, "Groceries", "expense")

	client.PostJSON("/api/entries", map[string]any{
		"date": "2026-12-01", "memo": "Opening balance",
		"lines": []map[string]any{
			{"account_id": checking, "amount_minor": 100000},
			{"account_id": opening, "amount_minor": -100000},
		},
	}).AssertCreated()
	client.PostJSON("/api/entries", groceries(checking, food)).AssertCreated()

	client.GetJSON("/api/accounts").AssertOK().AssertJSON(map[string]any{
		"data": []any{
			map[string]any{"name": "Checking", "balance_minor": 95750},
			map[string]any{"name": "Opening balance", "balance_minor": 100000},
			map[string]any{"name": "Groceries", "balance_minor": 4250},
		},
	})
}

func TestAnEntryThatDoesNotBalanceIsRefused(t *testing.T) {
	client := tests.New(t)
	checking := open(t, client, "Checking", "asset")
	food := open(t, client, "Groceries", "expense")

	entry := groceries(checking, food)
	entry["lines"].([]map[string]any)[1]["amount_minor"] = -4200

	client.PostJSON("/api/entries", entry).AssertUnprocessable().AssertInvalid("lines")
	client.AssertDatabaseCount("journal_entries", 0)
}

func TestARetryWithTheSameKeyPostsOnce(t *testing.T) {
	client := tests.New(t)
	checking := open(t, client, "Checking", "asset")
	food := open(t, client, "Groceries", "expense")
	retry := client.WithHeader("Idempotency-Key", "receipt-2026-12-23-001")

	first := retry.PostJSON("/api/entries", groceries(checking, food)).AssertCreated().JSON[account]()
	second := retry.PostJSON("/api/entries", groceries(checking, food)).AssertOK().JSON[account]()

	require.Equal(t, first.ID, second.ID)
	client.AssertDatabaseCount("journal_entries", 1)
	client.AssertDatabaseCount("journal_lines", 2)
}

func TestTheNightlyCheckFindsRowsChangedByHand(t *testing.T) {
	client := tests.New(t)
	checking := open(t, client, "Checking", "asset")
	food := open(t, client, "Groceries", "expense")
	client.PostJSON("/api/entries", groceries(checking, food)).AssertCreated()

	client.Command("books:check").AssertSuccessful().AssertErrorOutputContains("Every entry balances.")

	_, err := db.Exec(client.Context(), "update journal_lines set amount_minor = 4300 where amount_minor = 4250")
	require.NoError(t, err)

	client.Command("books:check").AssertExitCode(1).AssertErrorOutputContains("1 entries do not balance")
}
