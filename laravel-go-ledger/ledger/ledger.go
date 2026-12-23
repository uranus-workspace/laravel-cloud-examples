// Package ledger holds the rules of double-entry bookkeeping. It imports
// nothing from Laravel, so the rules can be tested and reused on their own.
package ledger

import (
	"errors"
	"fmt"
)

// Kind is the nature of an account.
type Kind string

const (
	Asset     Kind = "asset"     // bank accounts, cash
	Liability Kind = "liability" // credit cards, loans
	Equity    Kind = "equity"    // opening balances, owner's money
	Income    Kind = "income"    // salary, sales
	Expense   Kind = "expense"   // rent, groceries
)

// Kinds lists every kind, in the order a balance sheet shows them.
var Kinds = []Kind{Asset, Liability, Equity, Income, Expense}

// Account is a place money sits, or a category it is filed under.
type Account struct {
	ID       int64  `json:"id"`
	Name     string `json:"name"`
	Kind     Kind   `json:"kind"`
	Currency string `json:"currency"`
}

// Line is one side of an entry, in the minor unit of its account's currency
// (cents). A positive amount is a debit, a negative one a credit.
type Line struct {
	AccountID int64 `json:"account_id"`
	Amount    int64 `json:"amount_minor"`
}

// Entry is one movement of money between accounts.
type Entry struct {
	ID    int64  `json:"id"`
	Date  string `json:"date"`
	Memo  string `json:"memo"`
	Lines []Line `json:"lines"`
}

var (
	ErrTooFewLines    = errors.New("an entry needs at least two lines")
	ErrZeroLine       = errors.New("a line cannot be zero")
	ErrUnknownAccount = errors.New("the account does not exist")
	ErrMixedCurrency  = errors.New("all lines must be in the same currency")
	ErrUnbalanced     = errors.New("the lines must add up to zero")
)

// Validate checks an entry against the accounts it touches and returns the
// first rule it breaks.
func Validate(entry Entry, accounts map[int64]Account) error {
	if len(entry.Lines) < 2 {
		return ErrTooFewLines
	}

	var sum int64
	currency := ""
	for i, line := range entry.Lines {
		account, ok := accounts[line.AccountID]
		if !ok {
			return fmt.Errorf("line %d: %w", i+1, ErrUnknownAccount)
		}
		if line.Amount == 0 {
			return fmt.Errorf("line %d: %w", i+1, ErrZeroLine)
		}
		if currency == "" {
			currency = account.Currency
		}
		if account.Currency != currency {
			return fmt.Errorf("line %d: %w", i+1, ErrMixedCurrency)
		}
		sum += line.Amount
	}

	if sum != 0 {
		return fmt.Errorf("%w (off by %d)", ErrUnbalanced, sum)
	}

	return nil
}

// Balance turns the sum of an account's lines into the number a person
// expects to read: money in a bank account, debt on a card, money earned in
// an income category. Debits are positive in the books, so accounts that
// normally hold credits flip the sign.
func Balance(kind Kind, sum int64) int64 {
	switch kind {
	case Liability, Equity, Income:
		return -sum
	default:
		return sum
	}
}

// Split divides an amount into parts that add up to it exactly. The cents
// that do not divide evenly go to the first parts, one each: 100.00 in three
// parts is 33.34, 33.33 and 33.33.
func Split(total int64, parts int) []int64 {
	if parts <= 0 {
		return nil
	}

	out := make([]int64, parts)
	share, rest := total/int64(parts), total%int64(parts)
	for i := range out {
		out[i] = share
	}

	step := int64(1)
	if rest < 0 {
		step, rest = -1, -rest
	}
	for i := int64(0); i < rest; i++ {
		out[i] += step
	}

	return out
}
