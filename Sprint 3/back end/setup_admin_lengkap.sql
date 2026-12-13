-- =====================================================
-- NEXUS TIME - SETUP ADMIN LENGKAP (jalankan SATU file ini saja)
-- Supabase: SQL Editor -> New query -> tempel semua -> Run
-- Aman dijalankan berulang kali. Jalankan supabase.sql lebih dulu jika belum.
-- =====================================================


alter table public.admin_users add column if not exists username text;
create unique index if not exists admin_users_username_unik on public.admin_users (lower(username));

-- Mencari email login dari username (dipakai saat login)
create or replace function public.login_email(p_username text)
returns text
language sql
security definer
stable
set search_path = public
as $$
    select u.email::text
    from public.admin_users a
    join auth.users u on u.id = a.user_id
    where lower(a.username) = lower(trim(p_username))
    limit 1;
$$;

-- Username admin yang sedang login (untuk ditampilkan di menu Akun)
create or replace function public.username_saya()
returns text
language sql
security definer
stable
set search_path = public
as $$
    select username from public.admin_users where user_id = auth.uid();
$$;

-- Ubah username admin yang sedang login
create or replace function public.ubah_username(p_baru text)
returns void
language plpgsql
security definer
set search_path = public
as $$
begin
    if not public.is_admin() then
        raise exception 'Silakan login terlebih dahulu.';
    end if;

    p_baru := trim(p_baru);

    if char_length(p_baru) < 3 or char_length(p_baru) > 50
       or position('@' in p_baru) > 0 or p_baru ~ '\s' then
        raise exception 'Username 3-50 karakter, tanpa spasi dan tanpa tanda @.';
    end if;

    if exists (select 1 from public.admin_users
               where lower(username) = lower(p_baru) and user_id <> auth.uid()) then
        raise exception 'Username sudah digunakan.';
    end if;

    update public.admin_users set username = p_baru where user_id = auth.uid();
end;
$$;

grant execute on function public.login_email(text) to anon, authenticated;
grant execute on function public.username_saya() to authenticated;
grant execute on function public.ubah_username(text) to authenticated;


-- Daftar admin (hanya bisa dipanggil oleh admin)
create or replace function public.daftar_admin()
returns jsonb
language plpgsql
security definer
stable
set search_path = public
as $$
declare
    hasil jsonb;
begin
    if not public.is_admin() then
        raise exception 'Silakan login terlebih dahulu.';
    end if;

    select coalesce(jsonb_agg(jsonb_build_object(
               'user_id', a.user_id, 'username', a.username, 'email', u.email
           ) order by u.created_at), '[]'::jsonb)
      into hasil
      from public.admin_users a
      join auth.users u on u.id = a.user_id;

    return hasil;
end;
$$;

-- Menjadikan akun yang baru dibuat sebagai admin (hanya bisa dipanggil admin)
create or replace function public.daftarkan_admin(p_user_id uuid, p_username text)
returns void
language plpgsql
security definer
set search_path = public
as $$
begin
    if not public.is_admin() then
        raise exception 'Silakan login terlebih dahulu.';
    end if;

    p_username := trim(p_username);

    if char_length(p_username) < 3 or char_length(p_username) > 50
       or position('@' in p_username) > 0 or p_username ~ '\s' then
        raise exception 'Username 3-50 karakter, tanpa spasi dan tanpa tanda @.';
    end if;
    if not exists (select 1 from auth.users where id = p_user_id) then
        raise exception 'Akun belum terbentuk. Coba lagi.';
    end if;
    if exists (select 1 from public.admin_users where user_id = p_user_id) then
        raise exception 'Akun ini sudah menjadi admin.';
    end if;
    if exists (select 1 from public.admin_users where lower(username) = lower(p_username)) then
        raise exception 'Username sudah digunakan.';
    end if;

    insert into public.admin_users (user_id, username) values (p_user_id, p_username);
end;
$$;

-- Mencabut hak admin (akun login tetap ada, tapi tidak bisa masuk panel admin)
create or replace function public.cabut_admin(p_user_id uuid)
returns void
language plpgsql
security definer
set search_path = public
as $$
begin
    if not public.is_admin() then
        raise exception 'Silakan login terlebih dahulu.';
    end if;
    if p_user_id = auth.uid() then
        raise exception 'Tidak bisa mencabut akun yang sedang dipakai.';
    end if;
    delete from public.admin_users where user_id = p_user_id;
end;
$$;

grant execute on function public.daftar_admin() to authenticated;
grant execute on function public.daftarkan_admin(uuid, text) to authenticated;
grant execute on function public.cabut_admin(uuid) to authenticated;

-- ---------- Admin pertama (tanpa kode, hanya jika belum ada admin sama sekali) ----------
create or replace function public.ada_admin()
returns boolean
language sql
security definer
stable
set search_path = public
as $$
    select exists (select 1 from public.admin_users);
$$;

create or replace function public.daftar_admin_pertama(p_username text)
returns text
language plpgsql
security definer
set search_path = public
as $$
begin
    if auth.uid() is null then
        raise exception 'Silakan login terlebih dahulu.';
    end if;

    perform pg_advisory_xact_lock(7001);

    if exists (select 1 from public.admin_users) then
        raise exception 'Admin sudah ada. Silakan masuk dengan akun admin.';
    end if;

    p_username := trim(p_username);
    if char_length(p_username) < 3 or char_length(p_username) > 50
       or position('@' in p_username) > 0 or p_username ~ '\s' then
        raise exception 'Username 3-50 karakter, tanpa spasi dan tanpa tanda @.';
    end if;

    insert into public.admin_users (user_id, username) values (auth.uid(), p_username);
    return 'ok';
end;
$$;

grant execute on function public.ada_admin() to anon, authenticated;
grant execute on function public.daftar_admin_pertama(text) to authenticated;
