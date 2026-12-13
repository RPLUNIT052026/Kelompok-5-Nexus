-- =====================================================
-- NEXUS TIME - Setup Supabase
-- Jalankan di Supabase: SQL Editor -> New query -> tempel semua -> Run
-- =====================================================

-- ---------- TABEL ----------
create table if not exists public.products (
    id bigint generated always as identity primary key,
    name text not null,
    gender text default 'Unisex',
    category text default 'Klasik',
    price numeric(15,2) not null check (price > 0),
    stock int not null default 0 check (stock >= 0),
    description text default '',
    image text default '',
    case_color text default '#c9a063',
    dial_color text default '#f4ecd8',
    strap_color text default '#6b4423'
);

create table if not exists public.orders (
    id text primary key,
    date timestamptz not null default now(),
    name text not null,
    phone text not null,
    address text not null,
    items jsonb not null,
    total numeric(15,2) not null,
    payment_method text not null default 'transfer'
        check (payment_method in ('transfer','qris','ewallet','cod')),
    status text not null default 'Baru'
        check (status in ('Baru','Diproses','Dikirim','Selesai','Dibatalkan'))
);

-- Daftar akun yang boleh jadi admin (terhubung ke Supabase Auth)
create table if not exists public.admin_users (
    user_id uuid primary key references auth.users(id) on delete cascade
);

-- ---------- FUNGSI PENGECEK ADMIN ----------
create or replace function public.is_admin()
returns boolean
language sql
security definer
stable
set search_path = public
as $$
    select exists (select 1 from public.admin_users where user_id = auth.uid());
$$;

-- ---------- KEAMANAN (Row Level Security) ----------
alter table public.products    enable row level security;
alter table public.orders      enable row level security;
alter table public.admin_users enable row level security;

drop policy if exists "produk_baca_publik" on public.products;
drop policy if exists "produk_admin_tambah" on public.products;
drop policy if exists "produk_admin_ubah" on public.products;
drop policy if exists "produk_admin_hapus" on public.products;
drop policy if exists "pesanan_admin_baca" on public.orders;
drop policy if exists "pesanan_admin_ubah" on public.orders;

-- Semua orang boleh melihat produk; hanya admin yang boleh mengubah
create policy "produk_baca_publik" on public.products for select using (true);
create policy "produk_admin_tambah" on public.products for insert with check (public.is_admin());
create policy "produk_admin_ubah" on public.products for update using (public.is_admin()) with check (public.is_admin());
create policy "produk_admin_hapus" on public.products for delete using (public.is_admin());

-- Pesanan: hanya admin yang boleh membaca/mengubah.
-- Pembeli membuat pesanan lewat fungsi checkout() di bawah (bukan insert langsung).
create policy "pesanan_admin_baca" on public.orders for select using (public.is_admin());
create policy "pesanan_admin_ubah" on public.orders for update using (public.is_admin()) with check (public.is_admin());

-- admin_users: tanpa policy = tidak bisa diakses dari browser sama sekali

grant select on public.products to anon, authenticated;
grant insert, update, delete on public.products to authenticated;
grant select, update on public.orders to authenticated;

-- ---------- CHECKOUT (menggantikan aksi "checkout" di PHP) ----------
-- Harga diambil dari database (bukan dari browser) dan stok dikunci selama proses.
create or replace function public.checkout(
    p_name text, p_phone text, p_address text, p_payment text, p_items jsonb
)
returns text
language plpgsql
security definer
set search_path = public
as $$
declare
    it jsonb;
    v_id bigint;
    v_qty int;
    prod public.products%rowtype;
    v_items jsonb := '[]'::jsonb;
    v_total numeric := 0;
    v_code text;
begin
    if coalesce(trim(p_name), '') = '' or coalesce(trim(p_phone), '') = '' or coalesce(trim(p_address), '') = '' then
        raise exception 'Lengkapi data pemesanan.';
    end if;
    if p_items is null or jsonb_typeof(p_items) <> 'array' or jsonb_array_length(p_items) = 0 then
        raise exception 'Keranjang masih kosong.';
    end if;
    if p_payment is null or p_payment not in ('transfer','qris','ewallet','cod') then
        p_payment := 'transfer';
    end if;

    for it in select value from jsonb_array_elements(p_items) loop
        v_id  := coalesce((it->>'id')::bigint, 0);
        v_qty := coalesce((it->>'qty')::int, 0);
        if v_id <= 0 or v_qty <= 0 or v_qty > 100 then
            raise exception 'Data keranjang tidak valid.';
        end if;

        select * into prod from public.products where id = v_id for update;
        if not found or prod.stock < v_qty then
            raise exception 'Stok produk tidak mencukupi.';
        end if;

        update public.products set stock = stock - v_qty where id = v_id;
        v_total := v_total + prod.price * v_qty;
        v_items := v_items || jsonb_build_object(
            'id', v_id, 'name', prod.name, 'qty', v_qty, 'price', prod.price
        );
    end loop;

    v_code := 'NX' || to_char(now() at time zone 'Asia/Jakarta', 'YYMMDDHH24MISS')
              || (100 + floor(random() * 900))::int;

    insert into public.orders (id, name, phone, address, items, total, payment_method, status)
    values (v_code, trim(p_name), trim(p_phone), trim(p_address), v_items, v_total, p_payment, 'Baru');

    return v_code;
end;
$$;

-- ---------- LACAK PESANAN (menggantikan "cek_pesanan") ----------
-- Pesanan hanya tampil jika nomor pesanan DAN nomor HP cocok.
create or replace function public.cek_pesanan(p_id text, p_phone text)
returns jsonb
language plpgsql
security definer
set search_path = public
as $$
declare
    o public.orders%rowtype;
begin
    if coalesce(trim(p_id), '') = '' or coalesce(trim(p_phone), '') = '' then
        raise exception 'Nomor pesanan dan nomor WhatsApp wajib diisi.';
    end if;

    select * into o from public.orders where id = trim(p_id);

    if not found or
       regexp_replace(regexp_replace(o.phone, '\D', '', 'g'), '^62', '0') <>
       regexp_replace(regexp_replace(p_phone, '\D', '', 'g'), '^62', '0') then
        raise exception 'Pesanan tidak ditemukan. Periksa nomor pesanan dan nomor WhatsApp.';
    end if;

    return jsonb_build_object(
        'id', o.id, 'date', o.date, 'items', o.items, 'total', o.total,
        'payment_method', o.payment_method, 'status', o.status
    );
end;
$$;

grant execute on function public.is_admin() to anon, authenticated;
grant execute on function public.checkout(text, text, text, text, jsonb) to anon, authenticated;
grant execute on function public.cek_pesanan(text, text) to anon, authenticated;

-- ---------- PENYIMPANAN GAMBAR (menggantikan upload_gambar.php) ----------
insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values ('produk', 'produk', true, 5242880, array['image/jpeg','image/png','image/webp','image/gif'])
on conflict (id) do nothing;

drop policy if exists "produk_gambar_upload" on storage.objects;
drop policy if exists "produk_gambar_ubah" on storage.objects;
drop policy if exists "produk_gambar_hapus" on storage.objects;

create policy "produk_gambar_upload" on storage.objects for insert to authenticated
    with check (bucket_id = 'produk' and public.is_admin());
create policy "produk_gambar_ubah" on storage.objects for update to authenticated
    using (bucket_id = 'produk' and public.is_admin());
create policy "produk_gambar_hapus" on storage.objects for delete to authenticated
    using (bucket_id = 'produk' and public.is_admin());

-- ---------- CONTOH PRODUK (hanya diisi jika tabel masih kosong) ----------
insert into public.products (name, gender, category, price, stock, description)
select * from (values
    ('Aurora', 'Unisex', 'Klasik', 2850000, 12, 'Case emas mawar, dial krem, strap kulit cokelat.'),
    ('Chrono GT', 'Pria', 'Sport', 3450000, 8, 'Chronograph tangguh dengan desain sporty.'),
    ('Lumen', 'Unisex', 'Minimalis', 1650000, 20, 'Desain ramping dan elegan untuk sehari-hari.'),
    ('Obsidian', 'Pria', 'Klasik', 4200000, 5, 'Jam tangan hitam dengan aksen emas.'),
    ('Rosé Petite', 'Wanita', 'Klasik', 1950000, 14, 'Jam tangan wanita dengan warna rose gold.')
) as v(name, gender, category, price, stock, description)
where not exists (select 1 from public.products);

-- =====================================================
-- LANGKAH TERPISAH (jalankan SETELAH membuat user admin di
-- Authentication -> Users -> Add user, centang Auto Confirm):
-- ganti email di bawah dengan email admin kamu, lalu Run.
-- =====================================================
-- insert into public.admin_users (user_id)
-- select id from auth.users where email = 'email-admin-kamu@gmail.com';
