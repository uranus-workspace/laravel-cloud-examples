create table tasks (
  id bigserial primary key,
  title text not null,
  done boolean not null default false,
  created_at timestamptz not null default now()
);
