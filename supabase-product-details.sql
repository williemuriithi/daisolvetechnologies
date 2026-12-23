-- Daisolve: rich product details (descriptions, photos, specs, box contents, release date...).
-- Run once in Supabase: SQL Editor > New query > paste > Run. Safe to run again.
alter table public.products add column if not exists details jsonb;
-- make the API see the new column straight away
notify pgrst, 'reload schema';
