--
-- PostgreSQL database dump
--

\restrict e5HC5txeS6IZCkrhA4SkX7oLReR4tlYoRDgGHwna30J7Ne5cNzLRXESc4j9LTsW

-- Dumped from database version 16.16 (Debian 16.16-1.pgdg13+1)
-- Dumped by pg_dump version 16.16 (Debian 16.16-1.pgdg13+1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: activity_log; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.activity_log (
    id bigint NOT NULL,
    log_name character varying(255),
    description text NOT NULL,
    subject_type character varying(255),
    subject_id bigint,
    causer_type character varying(255),
    causer_id bigint,
    properties json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    event character varying(255),
    batch_uuid uuid
);


ALTER TABLE public.activity_log OWNER TO laravel_user;

--
-- Name: activity_log_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.activity_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.activity_log_id_seq OWNER TO laravel_user;

--
-- Name: activity_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.activity_log_id_seq OWNED BY public.activity_log.id;


--
-- Name: book_items; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.book_items (
    id bigint NOT NULL,
    book_id bigint NOT NULL,
    purchase_batch_id bigint NOT NULL,
    barcode character varying(255) NOT NULL,
    condition character varying(255) DEFAULT 'baru'::character varying NOT NULL,
    status character varying(255) DEFAULT 'tersedia'::character varying NOT NULL,
    location character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.book_items OWNER TO laravel_user;

--
-- Name: book_items_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.book_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.book_items_id_seq OWNER TO laravel_user;

--
-- Name: book_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.book_items_id_seq OWNED BY public.book_items.id;


--
-- Name: books; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.books (
    id bigint NOT NULL,
    title character varying(255) NOT NULL,
    author character varying(255) NOT NULL,
    publisher character varying(255) NOT NULL,
    gambar character varying(255),
    category_id bigint NOT NULL,
    published_year smallint NOT NULL,
    status character varying(255) DEFAULT 'tersedia'::character varying NOT NULL,
    stock integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    isbn character varying(255),
    CONSTRAINT books_status_check CHECK (((status)::text = ANY ((ARRAY['tersedia'::character varying, 'tidak_tersedia'::character varying])::text[])))
);


ALTER TABLE public.books OWNER TO laravel_user;

--
-- Name: books_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.books_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.books_id_seq OWNER TO laravel_user;

--
-- Name: books_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.books_id_seq OWNED BY public.books.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


ALTER TABLE public.cache OWNER TO laravel_user;

--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


ALTER TABLE public.cache_locks OWNER TO laravel_user;

--
-- Name: categories; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.categories (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.categories OWNER TO laravel_user;

--
-- Name: categories_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.categories_id_seq OWNER TO laravel_user;

--
-- Name: categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.categories_id_seq OWNED BY public.categories.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection character varying(255) NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.failed_jobs OWNER TO laravel_user;

--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.failed_jobs_id_seq OWNER TO laravel_user;

--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


ALTER TABLE public.job_batches OWNER TO laravel_user;

--
-- Name: jobs; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


ALTER TABLE public.jobs OWNER TO laravel_user;

--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.jobs_id_seq OWNER TO laravel_user;

--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: loans; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.loans (
    id bigint NOT NULL,
    kode character varying(255) NOT NULL,
    user_id bigint NOT NULL,
    book_id bigint NOT NULL,
    petugas_id bigint,
    tanggal_pinjam date NOT NULL,
    tanggal_kembali date NOT NULL,
    tanggal_dikembalikan date,
    total_denda integer DEFAULT 0 NOT NULL,
    keterangan text,
    status character varying(255) DEFAULT 'menunggu'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    book_item_id bigint,
    CONSTRAINT loans_status_check CHECK (((status)::text = ANY ((ARRAY['menunggu'::character varying, 'dipinjam'::character varying, 'dikembalikan'::character varying, 'dibatalkan'::character varying])::text[])))
);


ALTER TABLE public.loans OWNER TO laravel_user;

--
-- Name: loans_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.loans_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.loans_id_seq OWNER TO laravel_user;

--
-- Name: loans_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.loans_id_seq OWNED BY public.loans.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


ALTER TABLE public.migrations OWNER TO laravel_user;

--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.migrations_id_seq OWNER TO laravel_user;

--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


ALTER TABLE public.password_reset_tokens OWNER TO laravel_user;

--
-- Name: purchase_batches; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.purchase_batches (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    purchased_at date,
    supplier character varying(255),
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.purchase_batches OWNER TO laravel_user;

--
-- Name: purchase_batches_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.purchase_batches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.purchase_batches_id_seq OWNER TO laravel_user;

--
-- Name: purchase_batches_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.purchase_batches_id_seq OWNED BY public.purchase_batches.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


ALTER TABLE public.sessions OWNER TO laravel_user;

--
-- Name: users; Type: TABLE; Schema: public; Owner: laravel_user
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    role character varying(255) DEFAULT 'member'::character varying NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT users_role_check CHECK (((role)::text = ANY ((ARRAY['petugas'::character varying, 'admin'::character varying, 'member'::character varying])::text[])))
);


ALTER TABLE public.users OWNER TO laravel_user;

--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: laravel_user
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.users_id_seq OWNER TO laravel_user;

--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: laravel_user
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: activity_log id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.activity_log ALTER COLUMN id SET DEFAULT nextval('public.activity_log_id_seq'::regclass);


--
-- Name: book_items id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.book_items ALTER COLUMN id SET DEFAULT nextval('public.book_items_id_seq'::regclass);


--
-- Name: books id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.books ALTER COLUMN id SET DEFAULT nextval('public.books_id_seq'::regclass);


--
-- Name: categories id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.categories ALTER COLUMN id SET DEFAULT nextval('public.categories_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: loans id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.loans ALTER COLUMN id SET DEFAULT nextval('public.loans_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: purchase_batches id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.purchase_batches ALTER COLUMN id SET DEFAULT nextval('public.purchase_batches_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: activity_log; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.activity_log (id, log_name, description, subject_type, subject_id, causer_type, causer_id, properties, created_at, updated_at, event, batch_uuid) FROM stdin;
1	default	Menyetujui peminjaman buku Quo doloribus temporibus praesentium.	App\\Models\\Loan	1	App\\Models\\User	1	{"kode_peminjaman":"PJM261211030004RS4ZT","nama_buku":"Quo doloribus temporibus praesentium.","nama_peminjam":"Diah Halimah S.Pt","status":"dipinjam"}	2026-12-11 03:59:28	2026-12-11 03:59:28	\N	\N
2	default	Menyetujui peminjaman buku Omnis distinctio.	App\\Models\\Loan	6	App\\Models\\User	1	{"kode_peminjaman":"PJM261211030005TE9PX","nama_buku":"Omnis distinctio.","nama_peminjam":"Artanto Umay Tamba M.M.","status":"dipinjam"}	2026-12-11 04:00:20	2026-12-11 04:00:20	\N	\N
3	default	Menyetujui peminjaman buku Omnis distinctio.	App\\Models\\Loan	8	App\\Models\\User	1	{"kode_peminjaman":"PJM261211030005YCDQ6","nama_buku":"Omnis distinctio.","nama_peminjam":"Farah Fujiati","status":"dipinjam"}	2026-12-11 04:00:23	2026-12-11 04:00:23	\N	\N
4	default	Mengajukan peminjaman buku Molestiae magnam veritatis eligendi sed.	App\\Models\\Loan	16	App\\Models\\User	4	{"kode_peminjaman":"PJM261211054155BWZ","nama_buku":"Molestiae magnam veritatis eligendi sed.","nama_peminjam":"Alika Salsabila Laksita","status":"menunggu"}	2026-12-11 05:41:55	2026-12-11 05:41:55	\N	\N
5	default	Membatalkan peminjaman buku Officia necessitatibus et quo.	App\\Models\\Loan	5	App\\Models\\User	4	{"kode_peminjaman":"PJM261211030005IVF6K","nama_buku":"Officia necessitatibus et quo.","nama_peminjam":"Alika Salsabila Laksita","status":"dibatalkan"}	2026-12-11 05:42:06	2026-12-11 05:42:06	\N	\N
6	default	Mengembalikan buku Quo doloribus temporibus praesentium.	App\\Models\\Loan	1	App\\Models\\User	1	{"kode_peminjaman":"PJM261211030004RS4ZT","nama_buku":"Quo doloribus temporibus praesentium.","nama_peminjam":"Diah Halimah S.Pt","total_denda":4000,"status":"dikembalikan"}	2026-12-11 09:24:09	2026-12-11 09:24:09	\N	\N
7	default	Mengembalikan buku Omnis distinctio.	App\\Models\\Loan	6	App\\Models\\User	1	{"kode_peminjaman":"PJM261211030005TE9PX","nama_buku":"Omnis distinctio.","nama_peminjam":"Artanto Umay Tamba M.M.","total_denda":24000,"status":"dikembalikan"}	2026-12-11 09:24:18	2026-12-11 09:24:18	\N	\N
8	default	Mengembalikan buku Omnis distinctio.	App\\Models\\Loan	8	App\\Models\\User	1	{"kode_peminjaman":"PJM261211030005YCDQ6","nama_buku":"Omnis distinctio.","nama_peminjam":"Farah Fujiati","total_denda":3000,"status":"dikembalikan"}	2026-12-11 09:24:25	2026-12-11 09:24:25	\N	\N
\.


--
-- Data for Name: book_items; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.book_items (id, book_id, purchase_batch_id, barcode, condition, status, location, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: books; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.books (id, title, author, publisher, gambar, category_id, published_year, status, stock, created_at, updated_at, isbn) FROM stdin;
1	Officia necessitatibus et quo.	Keisha Yulianti	CV Anggraini	https://picsum.photos/seed/book-32817/300/450	9	2020	tersedia	2	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
2	Nihil qui earum.	Dadap Taswir Budiyanto M.Ak	PD Sitompul	https://picsum.photos/seed/book-40617/300/450	10	2018	tersedia	20	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
3	Doloremque est sed.	Uchita Jamalia Hassanah	CV Saputra Kuswandari	https://picsum.photos/seed/book-77847/300/450	11	2016	tersedia	8	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
4	Voluptatibus ut.	Mala Puspasari	PD Purnawati Nainggolan Tbk	https://picsum.photos/seed/book-98948/300/450	12	2017	tersedia	3	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
5	Molestiae magnam veritatis eligendi sed.	Kajen Mangunsong	Yayasan Lestari Putra	https://picsum.photos/seed/book-26989/300/450	13	2015	tersedia	4	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
6	Tempora ut consectetur nemo.	Ajimat Hutasoit	Yayasan Halim Suryatmi Tbk	https://picsum.photos/seed/book-50768/300/450	14	2024	tersedia	18	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
7	Placeat hic asperiores voluptatem.	Carla Farida	PT Kusumo (Persero) Tbk	https://picsum.photos/seed/book-1775/300/450	15	2018	tersedia	7	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
8	Placeat similique qui tempore.	Ajimat Santoso	PJ Handayani (Persero) Tbk	https://picsum.photos/seed/book-72040/300/450	16	2017	tersedia	14	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
9	Enim optio recusandae eum.	Zelda Kasiyah Andriani	PJ Kusmawati Winarsih	https://picsum.photos/seed/book-73873/300/450	17	2016	tersedia	14	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
11	Sunt placeat nam asperiores.	Banawa Lanang Prayoga	PT Suwarno Safitri	https://picsum.photos/seed/book-75964/300/450	19	2023	tersedia	2	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
12	Ad corporis velit.	Kemba Widodo S.Pt	Fa Dongoran Wijayanti	https://picsum.photos/seed/book-4787/300/450	20	2026	tersedia	8	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
13	Possimus rem ex.	Gasti Fujiati	Fa Sitorus Safitri Tbk	https://picsum.photos/seed/book-66797/300/450	21	2016	tersedia	12	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
15	Possimus ab repellat itaque.	Mitra Mustofa M.M.	CV Yulianti	https://picsum.photos/seed/book-24365/300/450	23	2021	tersedia	5	2026-12-11 03:00:04	2026-12-11 03:00:04	\N
14	Quo doloribus temporibus praesentium.	Vero Sihombing	UD Hassanah	https://picsum.photos/seed/book-32891/300/450	22	2022	tersedia	19	2026-12-11 03:00:04	2026-12-11 09:24:09	\N
10	Omnis distinctio.	Yunita Nasyidah	Fa Laksita Tbk	https://picsum.photos/seed/book-22078/300/450	18	2019	tersedia	11	2026-12-11 03:00:04	2026-12-11 09:24:25	\N
\.


--
-- Data for Name: cache; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.cache (key, value, expiration) FROM stdin;
\.


--
-- Data for Name: cache_locks; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.cache_locks (key, owner, expiration) FROM stdin;
\.


--
-- Data for Name: categories; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.categories (id, name, description, created_at, updated_at) FROM stdin;
1	Pemrograman	\N	2026-12-11 03:00:03	2026-12-11 03:00:03
2	Teknologi	\N	2026-12-11 03:00:03	2026-12-11 03:00:03
3	Pendidikan	\N	2026-12-11 03:00:03	2026-12-11 03:00:03
4	Novel	\N	2026-12-11 03:00:04	2026-12-11 03:00:04
5	Sejarah	\N	2026-12-11 03:00:04	2026-12-11 03:00:04
6	Bisnis	\N	2026-12-11 03:00:04	2026-12-11 03:00:04
7	Agama	\N	2026-12-11 03:00:04	2026-12-11 03:00:04
8	Sains	\N	2026-12-11 03:00:04	2026-12-11 03:00:04
9	nemo	Voluptatem ducimus esse est et cum.	2026-12-11 03:00:04	2026-12-11 03:00:04
10	nobis	Illum dolorum dolores facilis ea corrupti quia modi quia.	2026-12-11 03:00:04	2026-12-11 03:00:04
11	doloribus	Rerum est corporis consequuntur accusantium distinctio.	2026-12-11 03:00:04	2026-12-11 03:00:04
12	aut	Porro quia consequuntur cumque dolorum non officia qui.	2026-12-11 03:00:04	2026-12-11 03:00:04
13	facere	Dolorum totam sapiente sed fugiat sint dignissimos quidem.	2026-12-11 03:00:04	2026-12-11 03:00:04
14	sint	Qui quis quia est iste.	2026-12-11 03:00:04	2026-12-11 03:00:04
15	accusantium	Sunt exercitationem adipisci vitae.	2026-12-11 03:00:04	2026-12-11 03:00:04
16	qui	Et asperiores est ad neque praesentium.	2026-12-11 03:00:04	2026-12-11 03:00:04
17	cumque	Neque quasi est consequatur expedita atque.	2026-12-11 03:00:04	2026-12-11 03:00:04
18	et	Illum non mollitia magni ratione modi.	2026-12-11 03:00:04	2026-12-11 03:00:04
19	expedita	Occaecati voluptate error dignissimos sit aspernatur placeat.	2026-12-11 03:00:04	2026-12-11 03:00:04
20	nisi	Ullam sequi voluptas perspiciatis ut temporibus.	2026-12-11 03:00:04	2026-12-11 03:00:04
21	tempora	Quis velit officia sit velit.	2026-12-11 03:00:04	2026-12-11 03:00:04
22	quasi	Enim maiores id et ipsa.	2026-12-11 03:00:04	2026-12-11 03:00:04
23	earum	Impedit et delectus culpa fugiat laudantium illo.	2026-12-11 03:00:04	2026-12-11 03:00:04
\.


--
-- Data for Name: failed_jobs; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.failed_jobs (id, uuid, connection, queue, payload, exception, failed_at) FROM stdin;
\.


--
-- Data for Name: job_batches; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.job_batches (id, name, total_jobs, pending_jobs, failed_jobs, failed_job_ids, options, cancelled_at, created_at, finished_at) FROM stdin;
\.


--
-- Data for Name: jobs; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.jobs (id, queue, payload, attempts, reserved_at, available_at, created_at) FROM stdin;
\.


--
-- Data for Name: loans; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.loans (id, kode, user_id, book_id, petugas_id, tanggal_pinjam, tanggal_kembali, tanggal_dikembalikan, total_denda, keterangan, status, created_at, updated_at, book_item_id) FROM stdin;
2	PJM261211030004GZOHP	9	7	\N	2026-11-15	2026-11-22	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
3	PJM261211030005FQYRF	13	4	\N	2026-11-27	2026-12-04	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
4	PJM261211030005R2WY4	4	1	\N	2026-12-06	2026-12-13	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
7	PJM261211030005AG3US	9	1	\N	2026-11-28	2026-12-05	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
9	PJM261211030005RXSOH	12	3	\N	2026-11-25	2026-12-02	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
10	PJM261211030005SONLW	13	6	\N	2026-11-21	2026-11-28	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
11	PJM2612110300051FDNJ	5	3	\N	2026-11-27	2026-12-04	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
12	PJM261211030005DLOLB	7	11	\N	2026-11-15	2026-11-22	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
13	PJM261211030005MZ8O8	12	2	\N	2026-12-04	2026-12-11	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
14	PJM2612110300058M83G	7	3	\N	2026-12-09	2026-12-16	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
15	PJM261211030005GEQBL	6	4	\N	2026-11-17	2026-11-24	\N	0	\N	menunggu	2026-12-11 03:00:05	2026-12-11 03:00:05	\N
16	PJM261211054155BWZ	4	5	\N	2026-12-11	2026-12-13	\N	0	\N	menunggu	2026-12-11 05:41:55	2026-12-11 05:41:55	\N
5	PJM261211030005IVF6K	4	1	\N	2026-12-01	2026-12-08	\N	0	\N	dibatalkan	2026-12-11 03:00:05	2026-12-11 05:42:06	\N
1	PJM261211030004RS4ZT	13	14	1	2026-11-30	2026-12-07	2026-12-11	4000	\N	dikembalikan	2026-12-11 03:00:05	2026-12-11 09:24:09	\N
6	PJM261211030005TE9PX	8	10	1	2026-11-16	2026-11-23	2026-12-17	24000	\N	dikembalikan	2026-12-11 03:00:05	2026-12-11 09:24:18	\N
8	PJM261211030005YCDQ6	12	10	1	2026-12-01	2026-12-08	2026-12-11	3000	\N	dikembalikan	2026-12-11 03:00:05	2026-12-11 09:24:25	\N
\.


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.migrations (id, migration, batch) FROM stdin;
1	0001_01_01_000000_create_users_table	1
2	0001_01_01_000001_create_cache_table	1
3	0001_01_01_000002_create_jobs_table	1
4	2026_12_03_043545_create_categories_table	1
5	2026_12_03_045404_create_books_table	1
6	2026_12_03_055022_create_loans_table	1
7	2026_12_03_085800_create_activity_log_table	1
8	2026_12_03_085801_add_event_column_to_activity_log_table	1
9	2026_12_03_085802_add_batch_uuid_column_to_activity_log_table	1
10	2026_12_14_031911_create_purchase_batches_and_book_items_tables	2
\.


--
-- Data for Name: password_reset_tokens; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.password_reset_tokens (email, token, created_at) FROM stdin;
\.


--
-- Data for Name: purchase_batches; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.purchase_batches (id, code, purchased_at, supplier, notes, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.sessions (id, user_id, ip_address, user_agent, payload, last_activity) FROM stdin;
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: laravel_user
--

COPY public.users (id, name, email, email_verified_at, password, role, remember_token, created_at, updated_at) FROM stdin;
2	Administrator	admin@perpus.test	\N	$2y$12$HwwSzrAcInWrGS3.jWGvzeKUg531GNHaVj97Pajttdcf0L49pjrOe	admin	\N	2026-12-11 03:00:04	2026-12-11 03:00:04
3	Petugas Perpustakaan	petugas@perpus.test	\N	$2y$12$Hl/PJITZuF3bQFPBh9p1guF/AEnZVT9SNOQgBCZs.9klSxLP5A.vG	petugas	\N	2026-12-11 03:00:04	2026-12-11 03:00:04
6	Gadang Ozy Simanjuntak	mujur32@example.org	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	E8QiEXGxyV	2026-12-11 03:00:04	2026-12-11 03:00:04
7	Kasiyah Melani S.Farm	karimah.pratiwi@example.org	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	3mwN2aQNWO	2026-12-11 03:00:04	2026-12-11 03:00:04
8	Artanto Umay Tamba M.M.	karimah.mayasari@example.net	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	X2d7NkEFl7	2026-12-11 03:00:04	2026-12-11 03:00:04
9	Ina Permata	raharja81@example.com	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	wKPUdAQTBp	2026-12-11 03:00:04	2026-12-11 03:00:04
10	Ratna Kani Yuniar	pardi80@example.org	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	tKvQv6uPwv	2026-12-11 03:00:04	2026-12-11 03:00:04
11	Anita Yuniar	amaryati@example.net	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	x3RGrFrzdn	2026-12-11 03:00:04	2026-12-11 03:00:04
12	Farah Fujiati	xaryani@example.com	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	UsrGq9zwHs	2026-12-11 03:00:04	2026-12-11 03:00:04
13	Diah Halimah S.Pt	melinda76@example.org	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	IGNuPZ73U1	2026-12-11 03:00:04	2026-12-11 03:00:04
5	Latif Karma Prasasta	ciaobella.prakasa@example.org	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	TcPVAChpVE5zICNKSu0dphqyTtyx1dT0188C86ZZ6dGPmjqkmpY9QhZw3GZa	2026-12-11 03:00:04	2026-12-11 03:00:04
1	Admin	admin@gmail.com	2026-12-11 03:00:03	$2y$12$J3lAje15.xMeqNXBI/dtC.XCV07VWpGpwVUUxOOnAkEPya26U/sWi	admin	40Ittikzmw3VJedg3DGkfTDS4me3JJT4kqZuOQEK3W4UF6d2ea7Kzod2YKqs	2026-12-11 03:00:03	2026-12-11 03:00:03
4	Alika Salsabila Laksita	gilang.mardhiyah@example.net	2026-12-11 03:00:04	$2y$12$91cS.gUYp1aWr5L.gfx8Xu/YDqoUY5/v1vPSW.XvzJYwR1uUMWX4C	member	248fhQ8ZN4bJIwBEdKoB3xji3UeebBO56grclgE4wsvd8i0z38R9pFVV6lnD	2026-12-11 03:00:04	2026-12-11 03:00:04
\.


--
-- Name: activity_log_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.activity_log_id_seq', 8, true);


--
-- Name: book_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.book_items_id_seq', 1, false);


--
-- Name: books_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.books_id_seq', 15, true);


--
-- Name: categories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.categories_id_seq', 23, true);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.failed_jobs_id_seq', 1, false);


--
-- Name: jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.jobs_id_seq', 1, false);


--
-- Name: loans_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.loans_id_seq', 16, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.migrations_id_seq', 10, true);


--
-- Name: purchase_batches_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.purchase_batches_id_seq', 1, false);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: laravel_user
--

SELECT pg_catalog.setval('public.users_id_seq', 13, true);


--
-- Name: activity_log activity_log_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.activity_log
    ADD CONSTRAINT activity_log_pkey PRIMARY KEY (id);


--
-- Name: book_items book_items_barcode_unique; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.book_items
    ADD CONSTRAINT book_items_barcode_unique UNIQUE (barcode);


--
-- Name: book_items book_items_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.book_items
    ADD CONSTRAINT book_items_pkey PRIMARY KEY (id);


--
-- Name: books books_isbn_unique; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.books
    ADD CONSTRAINT books_isbn_unique UNIQUE (isbn);


--
-- Name: books books_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.books
    ADD CONSTRAINT books_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: categories categories_name_unique; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_name_unique UNIQUE (name);


--
-- Name: categories categories_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: loans loans_kode_unique; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.loans
    ADD CONSTRAINT loans_kode_unique UNIQUE (kode);


--
-- Name: loans loans_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.loans
    ADD CONSTRAINT loans_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: purchase_batches purchase_batches_code_unique; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.purchase_batches
    ADD CONSTRAINT purchase_batches_code_unique UNIQUE (code);


--
-- Name: purchase_batches purchase_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.purchase_batches
    ADD CONSTRAINT purchase_batches_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: activity_log_log_name_index; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX activity_log_log_name_index ON public.activity_log USING btree (log_name);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: causer; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX causer ON public.activity_log USING btree (causer_type, causer_id);


--
-- Name: failed_jobs_connection_queue_failed_at_index; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: subject; Type: INDEX; Schema: public; Owner: laravel_user
--

CREATE INDEX subject ON public.activity_log USING btree (subject_type, subject_id);


--
-- Name: book_items book_items_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.book_items
    ADD CONSTRAINT book_items_book_id_foreign FOREIGN KEY (book_id) REFERENCES public.books(id) ON DELETE RESTRICT;


--
-- Name: book_items book_items_purchase_batch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.book_items
    ADD CONSTRAINT book_items_purchase_batch_id_foreign FOREIGN KEY (purchase_batch_id) REFERENCES public.purchase_batches(id) ON DELETE RESTRICT;


--
-- Name: books books_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.books
    ADD CONSTRAINT books_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id) ON DELETE RESTRICT;


--
-- Name: loans loans_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.loans
    ADD CONSTRAINT loans_book_id_foreign FOREIGN KEY (book_id) REFERENCES public.books(id) ON DELETE RESTRICT;


--
-- Name: loans loans_book_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.loans
    ADD CONSTRAINT loans_book_item_id_foreign FOREIGN KEY (book_item_id) REFERENCES public.book_items(id) ON DELETE RESTRICT;


--
-- Name: loans loans_petugas_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.loans
    ADD CONSTRAINT loans_petugas_id_foreign FOREIGN KEY (petugas_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: loans loans_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: laravel_user
--

ALTER TABLE ONLY public.loans
    ADD CONSTRAINT loans_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict e5HC5txeS6IZCkrhA4SkX7oLReR4tlYoRDgGHwna30J7Ne5cNzLRXESc4j9LTsW

