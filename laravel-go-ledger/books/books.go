// Package books keeps the ledger in the database. The rules come from
// package ledger; this package only reads and writes rows.
package books

import (
	"context"
	"errors"

	"go.laravel.com/date"
	"go.laravel.com/db"

	"app/ledger"
)

// AccountBalance is an account with its balance as a person reads it.
type AccountBalance struct {
	ledger.Account
	Balance int64 `json:"balance_minor"`
}

// CreateAccount opens a new account.
func CreateAccount(ctx context.Context, account ledger.Account) (ledger.Account, error) {
	now := date.Now(ctx)
	id, err := db.Table("accounts").InsertGetID(ctx, db.Values{
		"name": account.Name, "kind": string(account.Kind), "currency": account.Currency,
		"created_at": now, "updated_at": now,
	})
	account.ID = id

	return account, err
}

// Balances lists every account with the sum of its lines.
func Balances(ctx context.Context) ([]AccountBalance, error) {
	type row struct {
		ID       int64  `db:"id"`
		Name     string `db:"name"`
		Kind     string `db:"kind"`
		Currency string `db:"currency"`
		Sum      int64  `db:"sum"`
	}
	rows, err := db.Select[row](ctx, `select a.id, a.name, a.kind, a.currency,
			coalesce(sum(l.amount_minor), 0) as sum
		from accounts a
		left join journal_lines l on l.account_id = a.id
		group by a.id, a.name, a.kind, a.currency
		order by a.id`)
	if err != nil {
		return nil, err
	}

	out := make([]AccountBalance, len(rows))
	for i, r := range rows {
		kind := ledger.Kind(r.Kind)
		out[i] = AccountBalance{
			Account: ledger.Account{ID: r.ID, Name: r.Name, Kind: kind, Currency: r.Currency},
			Balance: ledger.Balance(kind, r.Sum),
		}
	}

	return out, nil
}

// Post writes an entry after checking it with ledger.Validate. The entry and
// its lines are saved in one transaction, so a failure halfway leaves nothing
// behind. When key is not empty and an entry was already posted with it, Post
// returns that entry and created is false.
func Post(ctx context.Context, key string, entry ledger.Entry) (posted ledger.Entry, created bool, err error) {
	if key != "" {
		if existing, err := byKey(ctx, key); err == nil {
			return existing, false, nil
		} else if !db.IsNotFound(err) {
			return ledger.Entry{}, false, err
		}
	}

	accounts, err := accountsOf(ctx, entry.Lines)
	if err != nil {
		return ledger.Entry{}, false, err
	}
	if err := ledger.Validate(entry, accounts); err != nil {
		return ledger.Entry{}, false, err
	}

	err = db.Transaction(ctx, func(ctx context.Context) error {
		now := date.Now(ctx)
		values := db.Values{
			"entry_date": entry.Date, "memo": entry.Memo,
			"created_at": now, "updated_at": now,
		}
		if key != "" {
			values["idempotency_key"] = key
		}
		id, err := db.Table("journal_entries").InsertGetID(ctx, values)
		if err != nil {
			return err
		}
		entry.ID = id

		rows := make([]db.Values, len(entry.Lines))
		for i, line := range entry.Lines {
			rows[i] = db.Values{"journal_entry_id": id, "account_id": line.AccountID, "amount_minor": line.Amount}
		}

		return db.Table("journal_lines").Insert(ctx, rows...)
	})

	// Two requests with the same key can pass the check above at the same
	// time. The unique index lets only one of them in; the other one reads
	// what the first one wrote.
	if key != "" && db.IsUniqueViolation(err) {
		existing, err := byKey(ctx, key)
		return existing, false, err
	}

	return entry, err == nil, err
}

// Entries lists the newest entries with their lines.
func Entries(ctx context.Context, limit int) ([]ledger.Entry, error) {
	entries, err := db.Select[ledger.Entry](ctx, `select id, date_format(entry_date, '%Y-%m-%d') as date, memo
		from journal_entries order by entry_date desc, id desc limit ?`, limit)
	if err != nil || len(entries) == 0 {
		return entries, err
	}

	return withLines(ctx, entries)
}

// Unbalanced returns the ids of entries whose lines do not add up to zero.
// Post never writes one, so anything here was written some other way, such
// as by hand in a database console.
func Unbalanced(ctx context.Context) ([]int64, error) {
	return db.Select[int64](ctx, `select journal_entry_id from journal_lines
		group by journal_entry_id having sum(amount_minor) <> 0 order by journal_entry_id`)
}

func byKey(ctx context.Context, key string) (ledger.Entry, error) {
	entry, err := db.SelectOne[ledger.Entry](ctx, `select id, date_format(entry_date, '%Y-%m-%d') as date, memo
		from journal_entries where idempotency_key = ?`, key)
	if err != nil {
		return ledger.Entry{}, err
	}

	found, err := withLines(ctx, []ledger.Entry{entry})
	if err != nil {
		return ledger.Entry{}, err
	}

	return found[0], nil
}

func withLines(ctx context.Context, entries []ledger.Entry) ([]ledger.Entry, error) {
	ids := make([]int64, len(entries))
	index := make(map[int64]int, len(entries))
	for i, e := range entries {
		ids[i] = e.ID
		index[e.ID] = i
	}

	type row struct {
		EntryID   int64 `db:"journal_entry_id"`
		AccountID int64 `db:"account_id"`
		Amount    int64 `db:"amount_minor"`
	}
	rows, err := db.Select[row](ctx, `select journal_entry_id, account_id, amount_minor
		from journal_lines where journal_entry_id in (?) order by id`, db.In(ids))
	if err != nil {
		return nil, err
	}

	for _, r := range rows {
		i := index[r.EntryID]
		entries[i].Lines = append(entries[i].Lines, ledger.Line{AccountID: r.AccountID, Amount: r.Amount})
	}

	return entries, nil
}

func accountsOf(ctx context.Context, lines []ledger.Line) (map[int64]ledger.Account, error) {
	if len(lines) == 0 {
		return nil, ledger.ErrTooFewLines
	}

	ids := make([]int64, len(lines))
	for i, line := range lines {
		ids[i] = line.AccountID
	}

	found, err := db.Select[ledger.Account](ctx, "select id, name, kind, currency from accounts where id in (?)", db.In(ids))
	if err != nil {
		return nil, err
	}

	accounts := make(map[int64]ledger.Account, len(found))
	for _, a := range found {
		accounts[a.ID] = a
	}

	return accounts, nil
}

// IsRuleBroken reports whether err is one of the ledger's rules, which the
// client can fix, rather than a failure of the server.
func IsRuleBroken(err error) bool {
	for _, rule := range []error{ledger.ErrTooFewLines, ledger.ErrZeroLine, ledger.ErrUnknownAccount, ledger.ErrMixedCurrency, ledger.ErrUnbalanced} {
		if errors.Is(err, rule) {
			return true
		}
	}

	return false
}
