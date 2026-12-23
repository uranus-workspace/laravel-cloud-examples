package ledger_test

import (
	"testing"

	"github.com/stretchr/testify/assert"
	"github.com/stretchr/testify/require"

	"app/ledger"
)

var accounts = map[int64]ledger.Account{
	1: {ID: 1, Name: "Checking", Kind: ledger.Asset, Currency: "USD"},
	2: {ID: 2, Name: "Groceries", Kind: ledger.Expense, Currency: "USD"},
	3: {ID: 3, Name: "Savings in euros", Kind: ledger.Asset, Currency: "EUR"},
}

func TestABalancedEntryPasses(t *testing.T) {
	entry := ledger.Entry{Lines: []ledger.Line{
		{AccountID: 2, Amount: 4250},
		{AccountID: 1, Amount: -4250},
	}}

	require.NoError(t, ledger.Validate(entry, accounts))
}

func TestEntriesThatBreakARule(t *testing.T) {
	cases := map[string]struct {
		lines []ledger.Line
		want  error
	}{
		"one line":         {[]ledger.Line{{AccountID: 1, Amount: 100}}, ledger.ErrTooFewLines},
		"unbalanced":       {[]ledger.Line{{AccountID: 2, Amount: 4250}, {AccountID: 1, Amount: -4200}}, ledger.ErrUnbalanced},
		"zero line":        {[]ledger.Line{{AccountID: 2, Amount: 0}, {AccountID: 1, Amount: 0}}, ledger.ErrZeroLine},
		"unknown account":  {[]ledger.Line{{AccountID: 2, Amount: 100}, {AccountID: 9, Amount: -100}}, ledger.ErrUnknownAccount},
		"mixed currencies": {[]ledger.Line{{AccountID: 3, Amount: 100}, {AccountID: 1, Amount: -100}}, ledger.ErrMixedCurrency},
	}

	for name, c := range cases {
		t.Run(name, func(t *testing.T) {
			err := ledger.Validate(ledger.Entry{Lines: c.lines}, accounts)

			assert.ErrorIs(t, err, c.want)
		})
	}
}

func TestBalancesReadTheWayPeopleExpect(t *testing.T) {
	assert.Equal(t, int64(1000), ledger.Balance(ledger.Asset, 1000))
	assert.Equal(t, int64(1000), ledger.Balance(ledger.Liability, -1000))
	assert.Equal(t, int64(500), ledger.Balance(ledger.Income, -500))
	assert.Equal(t, int64(300), ledger.Balance(ledger.Expense, 300))
}

func TestSplitNeverLosesACent(t *testing.T) {
	assert.Equal(t, []int64{3334, 3333, 3333}, ledger.Split(10000, 3))
	assert.Equal(t, []int64{-3334, -3333, -3333}, ledger.Split(-10000, 3))
	assert.Equal(t, []int64{1, 1, 0}, ledger.Split(2, 3))

	var sum int64
	for _, part := range ledger.Split(99999, 7) {
		sum += part
	}
	assert.Equal(t, int64(99999), sum)
}
