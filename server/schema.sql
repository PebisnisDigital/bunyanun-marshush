CREATE TABLE IF NOT EXISTS bun_donations (
 id uuid PRIMARY KEY, amount integer NOT NULL CHECK(amount BETWEEN 1000 AND 100000000),
 method text NOT NULL CHECK(method IN ('transfer','qris')), payer text NOT NULL,
 status text NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','verified','rejected')),
 settlement_ref text UNIQUE, created_at timestamptz NOT NULL DEFAULT now(), reviewed_at timestamptz,
 CHECK ((status='verified') = (settlement_ref IS NOT NULL))
);
CREATE INDEX IF NOT EXISTS bun_donations_newest_idx ON bun_donations(created_at DESC);

ALTER TABLE bun_donations ADD COLUMN IF NOT EXISTS email text;
ALTER TABLE bun_donations ADD COLUMN IF NOT EXISTS whatsapp text;

ALTER TABLE bun_donations ADD COLUMN IF NOT EXISTS campaign text;
