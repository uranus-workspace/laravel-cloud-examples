create table links (
    code text primary key,
    url text not null,
    hits integer not null default 0,
    created_at timestamptz not null default now()
);
