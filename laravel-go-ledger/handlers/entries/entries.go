package entries

import (
	"go.laravel.com/validation"
	"go.laravel.com/validation/rule"
	"go.laravel.com/web"

	"app/books"
	"app/ledger"
)

type StoreEntry struct {
	Date  string      `json:"date"`
	Memo  string      `json:"memo"`
	Lines []LineInput `json:"lines"`
}

func (f *StoreEntry) Rules() validation.Rules {
	return validation.For(f,
		rule.Field(&f.Date, rule.Required, rule.DateFormat("2006-01-02")),
		rule.Field(&f.Memo, rule.Required, rule.Max(255)),
		rule.Field(&f.Lines, rule.Required, rule.Min(2), rule.Max(50)),
	)
}

type LineInput struct {
	AccountID int64 `json:"account_id"`
	Amount    int64 `json:"amount_minor"`
}

func (l *LineInput) Rules() validation.Rules {
	return validation.For(l,
		rule.Field(&l.AccountID, rule.Required),
	)
}

func Index(r *web.Request) *web.Response {
	found, err := books.Entries(r, 50)
	if err != nil {
		return web.Fail(err)
	}

	return web.JSON(map[string]any{"data": found})
}

func Store(r *web.Request) *web.Response {
	form, err := r.Validate[StoreEntry]()
	if err != nil {
		return web.Fail(err)
	}

	entry := ledger.Entry{Date: form.Date, Memo: form.Memo}
	for _, line := range form.Lines {
		entry.Lines = append(entry.Lines, ledger.Line{AccountID: line.AccountID, Amount: line.Amount})
	}

	posted, created, err := books.Post(r, r.Header.Get("Idempotency-Key"), entry)
	if books.IsRuleBroken(err) {
		return web.Invalid("lines", err.Error())
	}
	if err != nil {
		return web.Fail(err)
	}

	if !created {
		return web.JSON(posted)
	}

	return web.Created(posted)
}
