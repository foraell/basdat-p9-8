--
-- PostgreSQL database dump
--

\restrict rCzQQMTshuQ5ajfuGtxIuKoWWMZpyugjUO92lwL4fwQrznKnalXFGjIupczTlbi

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

-- Started on 2026-12-01 18:01:02

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

ALTER TABLE ONLY public.track_credit DROP CONSTRAINT track_credit_lagu_id_fkey;
ALTER TABLE ONLY public.track_credit DROP CONSTRAINT track_credit_kreator_id_fkey;
ALTER TABLE ONLY public.playlist DROP CONSTRAINT playlist_pengguna_id_fkey;
ALTER TABLE ONLY public.playlist_lagu DROP CONSTRAINT playlist_lagu_playlist_id_fkey;
ALTER TABLE ONLY public.playlist_lagu DROP CONSTRAINT playlist_lagu_lagu_id_fkey;
ALTER TABLE ONLY public.musisi_solo DROP CONSTRAINT musisi_solo_kreator_id_fkey;
ALTER TABLE ONLY public.lagu DROP CONSTRAINT lagu_lagu_original_id_fkey;
ALTER TABLE ONLY public.lagu DROP CONSTRAINT lagu_album_id_fkey;
ALTER TABLE ONLY public.grup_band DROP CONSTRAINT grup_band_kreator_id_fkey;
ALTER TABLE ONLY public.genre_lagu DROP CONSTRAINT genre_lagu_lagu_id_fkey;
ALTER TABLE ONLY public.genre_lagu DROP CONSTRAINT genre_lagu_genre_id_fkey;
ALTER TABLE ONLY public.album DROP CONSTRAINT album_kreator_id_fkey;
DROP INDEX public.idx_playlist_lagu_lagu;
DROP INDEX public.idx_lagu_judul;
DROP INDEX public.idx_kreator_nama;
DROP INDEX public.idx_genre_lagu_genre;
ALTER TABLE ONLY public.track_credit DROP CONSTRAINT track_credit_pkey;
ALTER TABLE ONLY public.playlist DROP CONSTRAINT playlist_pkey;
ALTER TABLE ONLY public.playlist_lagu DROP CONSTRAINT playlist_lagu_pkey;
ALTER TABLE ONLY public.pengguna DROP CONSTRAINT pengguna_pkey;
ALTER TABLE ONLY public.pengguna DROP CONSTRAINT pengguna_nama_pengguna_key;
ALTER TABLE ONLY public.pengguna DROP CONSTRAINT pengguna_email_key;
ALTER TABLE ONLY public.musisi_solo DROP CONSTRAINT musisi_solo_pkey;
ALTER TABLE ONLY public.lagu DROP CONSTRAINT lagu_pkey;
ALTER TABLE ONLY public.lagu DROP CONSTRAINT lagu_file_url_key;
ALTER TABLE ONLY public.kreator DROP CONSTRAINT kreator_pkey;
ALTER TABLE ONLY public.grup_band DROP CONSTRAINT grup_band_pkey;
ALTER TABLE ONLY public.genre DROP CONSTRAINT genre_pkey;
ALTER TABLE ONLY public.genre DROP CONSTRAINT genre_nama_genre_key;
ALTER TABLE ONLY public.genre_lagu DROP CONSTRAINT genre_lagu_pkey;
ALTER TABLE ONLY public.album DROP CONSTRAINT album_pkey;
ALTER TABLE ONLY public.album DROP CONSTRAINT album_cover_url_key;
DROP TABLE public.track_credit;
DROP TABLE public.playlist_lagu;
DROP TABLE public.playlist;
DROP TABLE public.pengguna;
DROP TABLE public.musisi_solo;
DROP TABLE public.lagu;
DROP TABLE public.kreator;
DROP TABLE public.grup_band;
DROP TABLE public.genre_lagu;
DROP TABLE public.genre;
DROP TABLE public.album;
SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 222 (class 1259 OID 25765)
-- Name: album; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.album (
    album_id character varying(10) NOT NULL,
    judul_album character varying(50) NOT NULL,
    tahun_rilis integer NOT NULL,
    cover_url character varying(255),
    kreator_id character varying(10) NOT NULL,
    CONSTRAINT album_tahun_rilis_check CHECK ((tahun_rilis >= 1900))
);


ALTER TABLE public.album OWNER TO postgres;

--
-- TOC entry 224 (class 1259 OID 25806)
-- Name: genre; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.genre (
    genre_id character varying(10) NOT NULL,
    nama_genre character varying(50) NOT NULL,
    deskripsi_genre text
);


ALTER TABLE public.genre OWNER TO postgres;

--
-- TOC entry 225 (class 1259 OID 25817)
-- Name: genre_lagu; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.genre_lagu (
    lagu_id character varying(10) NOT NULL,
    genre_id character varying(10) NOT NULL
);


ALTER TABLE public.genre_lagu OWNER TO postgres;

--
-- TOC entry 221 (class 1259 OID 25752)
-- Name: grup_band; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.grup_band (
    kreator_id character varying(10) NOT NULL,
    tahun_bentuk integer,
    jumlah_anggota integer,
    CONSTRAINT grup_band_jumlah_anggota_check CHECK ((jumlah_anggota > 0)),
    CONSTRAINT grup_band_tahun_bentuk_check CHECK ((tahun_bentuk >= 1900))
);


ALTER TABLE public.grup_band OWNER TO postgres;

--
-- TOC entry 219 (class 1259 OID 25730)
-- Name: kreator; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kreator (
    kreator_id character varying(10) NOT NULL,
    nama_kreator character varying(100) NOT NULL,
    biografi text,
    foto_url character varying(255)
);


ALTER TABLE public.kreator OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 25782)
-- Name: lagu; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.lagu (
    lagu_id character varying(10) NOT NULL,
    judul_lagu character varying(150) NOT NULL,
    durasi integer NOT NULL,
    tahun_rilis integer NOT NULL,
    file_url character varying(255),
    album_id character varying(10),
    lagu_original_id character varying(10),
    CONSTRAINT lagu_durasi_check CHECK ((durasi > 0)),
    CONSTRAINT lagu_file_url_check CHECK (((file_url)::text ~~ 'http%://%'::text)),
    CONSTRAINT lagu_tahun_rilis_check CHECK ((tahun_rilis >= 1900))
);


ALTER TABLE public.lagu OWNER TO postgres;

--
-- TOC entry 220 (class 1259 OID 25739)
-- Name: musisi_solo; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.musisi_solo (
    kreator_id character varying(10) NOT NULL,
    nama_asli character varying(100) NOT NULL,
    tanggal_lahir date,
    asal character varying(50),
    CONSTRAINT musisi_solo_tanggal_lahir_check CHECK ((tanggal_lahir < CURRENT_DATE))
);


ALTER TABLE public.musisi_solo OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 25854)
-- Name: pengguna; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengguna (
    pengguna_id character varying(10) NOT NULL,
    nama_pengguna character varying(50) NOT NULL,
    email character varying(100) NOT NULL,
    password_hash character varying(255) NOT NULL,
    tanggal_daftar timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT pengguna_email_check CHECK (((email)::text ~~ '%@%.%'::text)),
    CONSTRAINT pengguna_password_hash_check CHECK ((length((password_hash)::text) >= 60))
);


ALTER TABLE public.pengguna OWNER TO postgres;

--
-- TOC entry 228 (class 1259 OID 25871)
-- Name: playlist; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.playlist (
    playlist_id character varying(10) NOT NULL,
    nama_playlist character varying(100) NOT NULL,
    cover_playlist character varying(255),
    deskripsi text,
    tanggal_dibuat timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    pengguna_id character varying(10) NOT NULL
);


ALTER TABLE public.playlist OWNER TO postgres;

--
-- TOC entry 229 (class 1259 OID 25888)
-- Name: playlist_lagu; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.playlist_lagu (
    playlist_id character varying(10) NOT NULL,
    lagu_id character varying(10) NOT NULL
);


ALTER TABLE public.playlist_lagu OWNER TO postgres;

--
-- TOC entry 226 (class 1259 OID 25834)
-- Name: track_credit; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.track_credit (
    credit_id character varying(10) NOT NULL,
    peran character varying(50) NOT NULL,
    kreator_id character varying(10) NOT NULL,
    lagu_id character varying(10) NOT NULL,
    CONSTRAINT track_credit_peran_check CHECK (((peran)::text = ANY ((ARRAY['Vocalist'::character varying, 'Producer'::character varying, 'Songwriter'::character varying, 'Composer'::character varying, 'Arranger'::character varying, 'Vocal Director'::character varying, 'Mixing Engineer'::character varying, 'Mastering Engineer'::character varying])::text[])))
);


ALTER TABLE public.track_credit OWNER TO postgres;

--
-- TOC entry 5105 (class 0 OID 25765)
-- Dependencies: 222
-- Data for Name: album; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.album (album_id, judul_album, tahun_rilis, cover_url, kreator_id) FROM stdin;
ALB0000001	Fantaasia	2022	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTZH9Exj2kYHIuq3atQi_X0TZ6cEdZdBopAaEPc9QjEFXz3o2YQ4bEfauw&s=10	KRT0000001
ALB0000002	Manusia	2022	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTbK2fIg8AME5OVqMobvClnj1qdgd3QR407DKSGSg1wZAf-7dVBKGgm506A&s=10	KRT0000006
ALB0000003	Sebuah Kisah Klasik Untuk Masa Depan	2000	https://upload.wikimedia.org/wikipedia/id/b/be/Kisah_Klasik_Untuk_Masa_Depan.jpg?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=original	KRT0000008
ALB0000004	Selamat Ulang Tahun	2020	https://i.scdn.co/image/ab67616d0000b2736d57a5c60decaa8fb39d5afb	KRT0000007
ALB0000005	Sumbang	1983	https://i.scdn.co/image/ab67616d0000b273f389649356dbd279bca0c019g	KRT0000005
\.


--
-- TOC entry 5107 (class 0 OID 25806)
-- Dependencies: 224
-- Data for Name: genre; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.genre (genre_id, nama_genre, deskripsi_genre) FROM stdin;
GNR0000001	Pop Rock	Perpaduan antara melodi musik pop yang ringan dengan energi dan instrumen musik rock.
GNR0000002	Alternative Rock	Musik rock independen dengan eksplorasi distorsi gitar dinamis dan lirik ekspresif.
GNR0000003	Indie Pop	Subgenre musik pop yang diproduksi secara independen dengan karakter aransemen unik dan personal.
GNR0000004	Folk Pop	Perpaduan instrumen akustik musik folk yang hangat dengan struktur melodi pop modern.
GNR0000005	Smooth Jazz	Aliran jazz kontemporer dengan tempo santai, harmoni lembut, dan nuansa melodi yang menenangkan.
GNR0000006	Folk Rock / Country Rock	Kombinasi elemen penceritaan musik folk dan country dengan ritme serta instrumen band rock.
\.


--
-- TOC entry 5108 (class 0 OID 25817)
-- Dependencies: 225
-- Data for Name: genre_lagu; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.genre_lagu (lagu_id, genre_id) FROM stdin;
SNG0000001	GNR0000001
SNG0000002	GNR0000001
SNG0000003	GNR0000003
SNG0000003	GNR0000004
SNG0000004	GNR0000002
SNG0000005	GNR0000004
SNG0000006	GNR0000002
SNG0000007	GNR0000005
SNG0000008	GNR0000001
SNG0000008	GNR0000002
SNG0000009	GNR0000003
SNG0000009	GNR0000004
SNG0000010	GNR0000006
SNG0000012	GNR0000001
\.


--
-- TOC entry 5104 (class 0 OID 25752)
-- Dependencies: 221
-- Data for Name: grup_band; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.grup_band (kreator_id, tahun_bentuk, jumlah_anggota) FROM stdin;
KRT0000001	2019	4
KRT0000002	2012	5
KRT0000008	1996	3
KRT0000009	1986	4
KRT0000010	2012	3
\.


--
-- TOC entry 5102 (class 0 OID 25730)
-- Dependencies: 219
-- Data for Name: kreator; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.kreator (kreator_id, nama_kreator, biografi, foto_url) FROM stdin;
KRT0000001	Magnolia Celebration	Grup musik rock asal Bogor yang memadukan nuansa alternatif dan post-rock dengan atmosfer enerjik.	https://pophariini.com/wp-content/uploads/2023/03/PRESS-PHOTO-Magnolia-Celebration-03.jpg
KRT0000002	.feast	Grup musik rock asal Jakarta yang dikenal melalui lirik kritis bertema sosial dan politik.	https://assetd.kompas.id/8sE74nFY7ILPxwEwzUojVVtrnvE=/1024x683/smart/filters:format(webp):quality(80)/https://asset.kgnewsroom.com/photo/pre/2024/05/07/00037e58-a2f0-48d7-a8bb-4508f75d8295_jpeg.jpg
KRT0000003	Arif Satria	Akademisi dan musisi Indonesia (Mantan Rektor IPB University) yang aktif berkarya menulis dan membawakan lagu.	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSVgDbazYhOp9sunqT3iMJrhyySDugOcQTpH4P6uwN7cUlOpfnKF8mWjUm2&s=10
KRT0000004	Sal Priadi	Penyanyi dan penulis lagu solo asal Malang dengan gaya penulisan lirik puitis dan teatrikal.	https://images.genius.com/ea05b7307ec4c527f17d4f69907ceaf3.538x538x1.png
KRT0000005	Iwan Fals	Penyanyi, musisi, dan penulis lagu balada legendaris Indonesia yang dikenal lewat lagu-lagu bertema kemanusiaan.	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRrYMHvUzyA0izpUxsQASdGUVXXD5sDyFd-nbDaCZKEAuF4LpA6Zz637LU&s=10
KRT0000006	Tulus	Penyanyi dan penulis lagu solo asal Indonesia yang mengusung musik pop dan jazz.	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS-SdLBVotlp4ZOYbEsNigXZu6T1UgFiE1x1Pahax3mvACCvFoCEuN0nbjq&s=10
KRT0000007	Nadin Amizah	Penyanyi dan penulis lagu folk-pop dengan lirik puitis asal Bandung.	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSe6JhyijV7OwY1yfVGr07P836blymWngTCOnl6ZzgZ1A&s
KRT0000008	Sheila On 7	Grup musik pop rock legendaris asal Yogyakarta yang dibentuk pada tahun 1996.	https://cdn-brilio-net.akamaized.net/webp/news/2018/05/07/142459/1200xauto-22-tahun-berkarya-ini-11-transformasi-sheila-on-7-yang-makin-matang-180507i.jpg
KRT0000009	Dewa 19	Grup musik rock legendaris asal Surabaya yang dibentuk tahun 1986.	https://assets.promediateknologi.id/crop/0x0:0x0/1200x0/webp/photo/sinarharapan/2020/03/16/610-dewa_19__instagram_ari_lasso.jpeg
KRT0000010	NOAH	Grup musik pop rock asal Bandung yang sebelumnya dikenal sebagai Peterpan.	https://musica.id/wordpress/wp-content/uploads/2021/08/Salinan-FA_NOAH_REV-1-1024x716.jpg
KRT0000011	Rendy Pandugo	Penyanyi, penulis lagu, dan produser musik solo asal Indonesia.	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR3nhDjHrywt8TXdsFcK3JuDYp0CF9zmvZLD9fXN48KYg&s=10
\.


--
-- TOC entry 5106 (class 0 OID 25782)
-- Dependencies: 223
-- Data for Name: lagu; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.lagu (lagu_id, judul_lagu, durasi, tahun_rilis, file_url, album_id, lagu_original_id) FROM stdin;
SNG0000001	Separuh Aku	268	2012	https://www.youtube.com/watch?v=noah_separuhaku11	\N	\N
SNG0000002	Kangen	332	1992	https://www.youtube.com/watch?v=dewa19_kangen12	\N	\N
SNG0000003	Ada titik-titik di ujung doa	240	2024	https://www.youtube.com/watch?v=salpriadi_titikdoa13	\N	\N
SNG0000004	Tarot	288	2024	https://www.youtube.com/watch?v=feast_tarot14	\N	\N
SNG0000005	Kampus Terbaik	220	2023	https://www.youtube.com/watch?v=arifsatria_kampus15	\N	\N
SNG0000006	Magnolia	245	2023	https://youtu.be/3UdVruU2qGc?si=O5YRKMLmy2-noMpD	ALB0000001	\N
SNG0000007	Hati-Hati di Jalan	242	2022	https://youtu.be/_N6vSc_mT6I?si=Nn0mrLQZNzV9BkjO	ALB0000002	\N
SNG0000008	Sebuah Kisah Klasik	235	2000	https://youtu.be/9SFdgNDlklk?si=d8VPv7sbWdwsDbXe	ALB0000003	\N
SNG0000009	Bertaut	316	2020	https://youtu.be/HyhLsy6b0XI?si=v231WuD-ExOvDZoX	ALB0000004	\N
SNG0000010	Sumbang	260	1983	https://youtu.be/Ivkxgr45PZk?si=cg-Qi5NGcVzQNr5v	ALB0000005	\N
SNG0000012	Sebuah Kisah Klasik (Rendy Pandugo Version)	255	2019	https://youtu.be/Cqu3bJ7Tqeg?si=XwexWrIc3X7ofTsr	\N	SNG0000008
\.


--
-- TOC entry 5103 (class 0 OID 25739)
-- Dependencies: 220
-- Data for Name: musisi_solo; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.musisi_solo (kreator_id, nama_asli, tanggal_lahir, asal) FROM stdin;
KRT0000003	Prof. Dr. Arif Satria, S.P., M.Si.	1971-09-17	Pekalongan
KRT0000004	Salmantyo Ashrizky Priadi	1992-04-30	Malang
KRT0000005	Virgiawan Listanto	1961-09-03	Jakarta
KRT0000006	Muhammad Tulus Rusydi	1987-08-20	Bukittinggi
KRT0000007	Nadin Amizah Harahap	2000-05-28	Bandung
KRT0000011	Rendy Pandugo	1985-05-07	Medan, Indonesia
\.


--
-- TOC entry 5110 (class 0 OID 25854)
-- Dependencies: 227
-- Data for Name: pengguna; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pengguna (pengguna_id, nama_pengguna, email, password_hash, tanggal_daftar) FROM stdin;
USR0000001	adam_farrel	adam.farrel@apps.ipb.ac.id	02bbfe936157d05b0af436e65244e1504126b08c9257be2b3b131c46ac29cc3b	2026-11-16 13:46:01.703676
USR0000002	rafi_gauza	rafi.gauza@apps.ipb.ac.id	27d3a3d89ab2055823f4bf6e2048bf2106d90d62c8d1e7c352aa2fed50adeda3	2026-11-16 13:46:01.703676
USR0000003	devinicus_d	devinicus@apps.ipb.ac.id	8bdb46d2292e818d9e71c614be74c2c389661c3f74e4e56d328d8f5c2b05fa41	2026-11-16 13:46:01.703676
USR0000004	nadia_putri	nadia.putri@gmail.com	d6cfbeafc3961f1ea1666492f0784d3e8ec5cc2ff0f9baedd9c0443430c85405	2026-11-16 13:46:01.703676
USR0000005	bima_sakti	bima.sakti@yahoo.com	8b2693d5b865a3682100301e36fb3a4ba8ed99165745e0f10e7bd15ece4bdf78	2026-11-16 13:46:01.703676
USR4976677	Abi Eja	abieja_677@katalogmusik.local	46fff475d92ae24321d52cd8fdbc93ea0786eb13346bda74834d83f1c900eb9e	2026-11-25 17:14:04.628323
USR1856034	Kadota Parker	kadotaparker_244@katalogmusik.local	$2y$10$cV4nq/ZByQ1xkmM8IJ8F1ONIxms9diwopwqG.v6uIPJV/nQs7vaAO	2026-11-29 15:30:06.615241
\.


--
-- TOC entry 5111 (class 0 OID 25871)
-- Dependencies: 228
-- Data for Name: playlist; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.playlist (playlist_id, nama_playlist, cover_playlist, deskripsi, tanggal_dibuat, pengguna_id) FROM stdin;
PLY0000001	Morning vibes	https://cdn.katalogmusik.com/playlist/morning_vibes.jpg	Kumpulan lagu pilihan untuk mengawali pagi hari dengan semangat.	2026-11-16 13:46:43.601994	USR0000001
PLY0000002	sad banget	https://cdn.katalogmusik.com/playlist/sad_banget.jpg	Daftar putar lagu-lagu sendu dan penuh emosi untuk menemani suasana galau.	2026-11-16 13:46:43.601994	USR0000002
PLY0000003	relax	https://cdn.katalogmusik.com/playlist/relax.jpg	Lagu-lagu bertempo tenang dan menenangkan pikiran saat bersantai.	2026-11-16 13:46:43.601994	USR0000003
PLY0000004	IPB jaya	https://cdn.katalogmusik.com/playlist/ipb_jaya.jpg	Lagu kebanggaan dan semangat almamater IPB University.	2026-11-16 13:46:43.601994	USR0000001
PLY0000005	Happy vibes	https://cdn.katalogmusik.com/playlist/happy_vibes.jpg	Deretan lagu enerjik yang membangkitkan suasana hati gembira.	2026-11-16 13:46:43.601994	USR0000004
PLY7269962	Nugas	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRb-UBSaui5oMdlLdEzO0_hQQNyUCqQgh9cpyaYU78IZZvUlIJ7GtkP_9s&s=10	Menemani Nugas	2026-11-29 18:25:07.133524	USR1856034
\.


--
-- TOC entry 5112 (class 0 OID 25888)
-- Dependencies: 229
-- Data for Name: playlist_lagu; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.playlist_lagu (playlist_id, lagu_id) FROM stdin;
PLY0000001	SNG0000007
PLY0000001	SNG0000008
PLY0000001	SNG0000004
PLY0000002	SNG0000006
PLY0000002	SNG0000009
PLY0000002	SNG0000001
PLY0000002	SNG0000002
PLY0000003	SNG0000006
PLY0000003	SNG0000003
PLY0000004	SNG0000005
PLY0000005	SNG0000010
PLY0000005	SNG0000004
PLY7269962	SNG0000003
PLY7269962	SNG0000007
PLY7269962	SNG0000005
PLY7269962	SNG0000002
\.


--
-- TOC entry 5109 (class 0 OID 25834)
-- Dependencies: 226
-- Data for Name: track_credit; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.track_credit (credit_id, peran, kreator_id, lagu_id) FROM stdin;
CRD0000001	Vocalist	KRT0000010	SNG0000001
CRD0000002	Vocalist	KRT0000009	SNG0000002
CRD0000003	Vocalist	KRT0000004	SNG0000003
CRD0000004	Vocalist	KRT0000002	SNG0000004
CRD0000005	Songwriter	KRT0000003	SNG0000005
CRD0000006	Composer	KRT0000001	SNG0000006
CRD0000007	Vocalist	KRT0000006	SNG0000007
CRD0000008	Vocalist	KRT0000008	SNG0000008
CRD0000009	Vocalist	KRT0000007	SNG0000009
CRD0000010	Vocalist	KRT0000005	SNG0000010
CRD0000011	Songwriter	KRT0000006	SNG0000007
CRD0000012	Arranger	KRT0000001	SNG0000006
CRD0000013	Songwriter	KRT0000008	SNG0000012
CRD0000014	Vocalist	KRT0000011	SNG0000012
\.


--
-- TOC entry 4915 (class 2606 OID 25776)
-- Name: album album_cover_url_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.album
    ADD CONSTRAINT album_cover_url_key UNIQUE (cover_url);


--
-- TOC entry 4917 (class 2606 OID 25774)
-- Name: album album_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.album
    ADD CONSTRAINT album_pkey PRIMARY KEY (album_id);


--
-- TOC entry 4928 (class 2606 OID 25823)
-- Name: genre_lagu genre_lagu_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.genre_lagu
    ADD CONSTRAINT genre_lagu_pkey PRIMARY KEY (lagu_id, genre_id);


--
-- TOC entry 4924 (class 2606 OID 25816)
-- Name: genre genre_nama_genre_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.genre
    ADD CONSTRAINT genre_nama_genre_key UNIQUE (nama_genre);


--
-- TOC entry 4926 (class 2606 OID 25814)
-- Name: genre genre_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.genre
    ADD CONSTRAINT genre_pkey PRIMARY KEY (genre_id);


--
-- TOC entry 4913 (class 2606 OID 25759)
-- Name: grup_band grup_band_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.grup_band
    ADD CONSTRAINT grup_band_pkey PRIMARY KEY (kreator_id);


--
-- TOC entry 4909 (class 2606 OID 25738)
-- Name: kreator kreator_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kreator
    ADD CONSTRAINT kreator_pkey PRIMARY KEY (kreator_id);


--
-- TOC entry 4920 (class 2606 OID 25795)
-- Name: lagu lagu_file_url_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.lagu
    ADD CONSTRAINT lagu_file_url_key UNIQUE (file_url);


--
-- TOC entry 4922 (class 2606 OID 25793)
-- Name: lagu lagu_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.lagu
    ADD CONSTRAINT lagu_pkey PRIMARY KEY (lagu_id);


--
-- TOC entry 4911 (class 2606 OID 25746)
-- Name: musisi_solo musisi_solo_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.musisi_solo
    ADD CONSTRAINT musisi_solo_pkey PRIMARY KEY (kreator_id);


--
-- TOC entry 4933 (class 2606 OID 25870)
-- Name: pengguna pengguna_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengguna
    ADD CONSTRAINT pengguna_email_key UNIQUE (email);


--
-- TOC entry 4935 (class 2606 OID 25868)
-- Name: pengguna pengguna_nama_pengguna_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengguna
    ADD CONSTRAINT pengguna_nama_pengguna_key UNIQUE (nama_pengguna);


--
-- TOC entry 4937 (class 2606 OID 25866)
-- Name: pengguna pengguna_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengguna
    ADD CONSTRAINT pengguna_pkey PRIMARY KEY (pengguna_id);


--
-- TOC entry 4942 (class 2606 OID 25894)
-- Name: playlist_lagu playlist_lagu_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.playlist_lagu
    ADD CONSTRAINT playlist_lagu_pkey PRIMARY KEY (playlist_id, lagu_id);


--
-- TOC entry 4939 (class 2606 OID 25882)
-- Name: playlist playlist_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.playlist
    ADD CONSTRAINT playlist_pkey PRIMARY KEY (playlist_id);


--
-- TOC entry 4931 (class 2606 OID 25843)
-- Name: track_credit track_credit_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.track_credit
    ADD CONSTRAINT track_credit_pkey PRIMARY KEY (credit_id);


--
-- TOC entry 4929 (class 1259 OID 25905)
-- Name: idx_genre_lagu_genre; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_genre_lagu_genre ON public.genre_lagu USING btree (genre_id);


--
-- TOC entry 4907 (class 1259 OID 25908)
-- Name: idx_kreator_nama; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_kreator_nama ON public.kreator USING btree (nama_kreator);


--
-- TOC entry 4918 (class 1259 OID 25907)
-- Name: idx_lagu_judul; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_lagu_judul ON public.lagu USING btree (judul_lagu);


--
-- TOC entry 4940 (class 1259 OID 25906)
-- Name: idx_playlist_lagu_lagu; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_playlist_lagu_lagu ON public.playlist_lagu USING btree (lagu_id);


--
-- TOC entry 4945 (class 2606 OID 25777)
-- Name: album album_kreator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.album
    ADD CONSTRAINT album_kreator_id_fkey FOREIGN KEY (kreator_id) REFERENCES public.kreator(kreator_id);


--
-- TOC entry 4948 (class 2606 OID 25829)
-- Name: genre_lagu genre_lagu_genre_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.genre_lagu
    ADD CONSTRAINT genre_lagu_genre_id_fkey FOREIGN KEY (genre_id) REFERENCES public.genre(genre_id);


--
-- TOC entry 4949 (class 2606 OID 25824)
-- Name: genre_lagu genre_lagu_lagu_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.genre_lagu
    ADD CONSTRAINT genre_lagu_lagu_id_fkey FOREIGN KEY (lagu_id) REFERENCES public.lagu(lagu_id);


--
-- TOC entry 4944 (class 2606 OID 25760)
-- Name: grup_band grup_band_kreator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.grup_band
    ADD CONSTRAINT grup_band_kreator_id_fkey FOREIGN KEY (kreator_id) REFERENCES public.kreator(kreator_id);


--
-- TOC entry 4946 (class 2606 OID 25796)
-- Name: lagu lagu_album_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.lagu
    ADD CONSTRAINT lagu_album_id_fkey FOREIGN KEY (album_id) REFERENCES public.album(album_id);


--
-- TOC entry 4947 (class 2606 OID 25801)
-- Name: lagu lagu_lagu_original_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.lagu
    ADD CONSTRAINT lagu_lagu_original_id_fkey FOREIGN KEY (lagu_original_id) REFERENCES public.lagu(lagu_id);


--
-- TOC entry 4943 (class 2606 OID 25747)
-- Name: musisi_solo musisi_solo_kreator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.musisi_solo
    ADD CONSTRAINT musisi_solo_kreator_id_fkey FOREIGN KEY (kreator_id) REFERENCES public.kreator(kreator_id);


--
-- TOC entry 4953 (class 2606 OID 25900)
-- Name: playlist_lagu playlist_lagu_lagu_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.playlist_lagu
    ADD CONSTRAINT playlist_lagu_lagu_id_fkey FOREIGN KEY (lagu_id) REFERENCES public.lagu(lagu_id);


--
-- TOC entry 4954 (class 2606 OID 25895)
-- Name: playlist_lagu playlist_lagu_playlist_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.playlist_lagu
    ADD CONSTRAINT playlist_lagu_playlist_id_fkey FOREIGN KEY (playlist_id) REFERENCES public.playlist(playlist_id);


--
-- TOC entry 4952 (class 2606 OID 25883)
-- Name: playlist playlist_pengguna_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.playlist
    ADD CONSTRAINT playlist_pengguna_id_fkey FOREIGN KEY (pengguna_id) REFERENCES public.pengguna(pengguna_id);


--
-- TOC entry 4950 (class 2606 OID 25844)
-- Name: track_credit track_credit_kreator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.track_credit
    ADD CONSTRAINT track_credit_kreator_id_fkey FOREIGN KEY (kreator_id) REFERENCES public.kreator(kreator_id);


--
-- TOC entry 4951 (class 2606 OID 25849)
-- Name: track_credit track_credit_lagu_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.track_credit
    ADD CONSTRAINT track_credit_lagu_id_fkey FOREIGN KEY (lagu_id) REFERENCES public.lagu(lagu_id);


-- Completed on 2026-12-01 18:01:02

--
-- PostgreSQL database dump complete
--

\unrestrict rCzQQMTshuQ5ajfuGtxIuKoWWMZpyugjUO92lwL4fwQrznKnalXFGjIupczTlbi

