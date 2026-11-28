1. AniZip API (Direct AniList ID Support)

AniZip accepts an anilist_id directly in a single GET request and returns full episode metadata aggregated from TVDB, AniDB, and TMDB without requiring API keys or manual ID conversion:
http
GET https://api.ani.zip/mappings?anilist_id=199007

Result

{"titles":{"x-jat":"#Zombie Sagashitemasu","ja":"#ゾンビさがしてます","en":"#I`m Looking for a Zombie","zh-Hant":"#尋找殭屍中"},"episodes":{"1":{"tvdbShowId":468324,"tvdbId":11345578,"seasonNumber":1,"episodeNumber":1,"absoluteEpisodeNumber":1,"title":{"en":"I`m Looking For My Dad"},"airDate":"2026-10-03","airDateUtc":"2026-10-03T14:30:00Z","runtime":24,"overview":"13 years after the \"Red Day,\" Aki leaves the village with Natsuki and Haru to search for her father.","image":"https://artworks.thetvdb.com/banners/v4/episode/11345578/screencap/6aba37366c981.jpg","episode":"1","anidbEid":316607,"length":25,"airdate":"2026-10-03","rating":"6.49"},"2":{"tvdbShowId":468324,"tvdbId":12017009,"seasonNumber":1,"episodeNumber":2,"absoluteEpisodeNumber":2,"title":{"en":"I`m Looking For My Friends"},"airDate":"2026-10-10","airDateUtc":"2026-10-10T14:30:00Z","runtime":24,"overview":"Aki and her group meet Mikazuki, who is searching for her friends.","image":"https://artworks.thetvdb.com/banners/v4/episode/12017009/screencap/6ac36f0cae5ce.jpg","episode":"2","anidbEid":316608,"length":25,"airdate":"2026-10-10","rating":"5.71"},"3":{"tvdbShowId":468324,"tvdbId":12017010,"seasonNumber":1,"episodeNumber":3,"absoluteEpisodeNumber":3,"title":{"en":"I`m Looking For a Photo Shop"},"airDate":"2026-10-17","airDateUtc":"2026-10-17T14:30:00Z","runtime":24,"overview":"Aki and her group go out to find a photo shop to develop the film left in her dad's camera.","image":"https://artworks.thetvdb.com/banners/v4/episode/12017010/screencap/6acca7cba2411.jpg","episode":"3","anidbEid":316609,"length":25,"airdate":"2026-10-17","rating":"6.10"},"4":{"tvdbShowId":468324,"tvdbId":12017011,"seasonNumber":1,"episodeNumber":4,"absoluteEpisodeNumber":4,"title":{"en":"I`m Looking For a Hospital"},"airDate":"2026-10-24","airDateUtc":"2026-10-24T14:30:00Z","runtime":24,"overview":"Aki and Yu set out to find a hospital to treat Natsuki's wound.","image":"https://artworks.thetvdb.com/banners/v4/episode/12017011/screencap/6ad5e41ed2473.jpg","episode":"4","anidbEid":316610,"length":25,"airdate":"2026-10-24","rating":"6.88"},"5":{"tvdbShowId":468324,"tvdbId":12017012,"seasonNumber":1,"episodeNumber":5,"absoluteEpisodeNumber":5,"title":{"en":"I`m Looking For a Mechanic"},"airDate":"2026-10-31","airDateUtc":"2026-10-31T14:30:00Z","runtime":24,"overview":"Yu and Haru meet Toka while looking for parts to fix the car.","image":"https://artworks.thetvdb.com/banners/v4/episode/12017012/screencap/6adf2462b3cb8.jpg","episode":"5","anidbEid":317632,"length":25,"airdate":"2026-10-31","rating":"5.71"},"6":{"tvdbShowId":468324,"tvdbId":12017013,"seasonNumber":1,"episodeNumber":6,"absoluteEpisodeNumber":6,"airDate":"2026-11-14","airDateUtc":"2026-11-14T14:30:00Z","runtime":24,"image":"https://artworks.thetvdb.com/banners/v4/episode/12017013/screencap/6af19107a20ad.jpg","episode":"6","anidbEid":317633,"length":25,"airdate":"2026-11-14","title":{"en":null}},"7":{"tvdbShowId":468324,"tvdbId":12017014,"seasonNumber":1,"episodeNumber":7,"absoluteEpisodeNumber":7,"airDate":"2026-11-21","airDateUtc":"2026-11-21T14:30:00Z","runtime":24,"episode":"7","anidbEid":317634,"length":25,"airdate":"2026-11-21","title":{"en":null}},"8":{"tvdbShowId":468324,"tvdbId":12017015,"seasonNumber":1,"episodeNumber":8,"absoluteEpisodeNumber":8,"airDate":"2026-11-28","airDateUtc":"2026-11-28T14:30:00Z","runtime":24,"episode":"8","anidbEid":317635,"length":25,"airdate":"2026-11-28","title":{"en":null}}},"episodeCount":12,"specialCount":0,"images":[{"coverType":"Banner","url":"https://artworks.thetvdb.com/banners/v4/series/468324/banners/6ac73ec156514.jpg"},{"coverType":"Poster","url":"https://artworks.thetvdb.com/banners/v4/series/468324/posters/68cd41f9166a0.jpg"},{"coverType":"Fanart","url":"https://artworks.thetvdb.com/banners/v4/series/468324/backgrounds/6ac20fb2da72d.jpg"},{"coverType":"Clearlogo","url":"https://artworks.thetvdb.com/banners/v4/series/468324/clearlogo/6ac20ff558890.png"}],"mappings":{"animeplanet_id":"zombie-sagashitemasu","kitsu_id":50170,"mal_id":62524,"type":"TV","anilist_id":199007,"anisearch_id":20901,"anidb_id":19586,"notifymoe_id":null,"livechart_id":13327,"thetvdb_id":468324,"imdb_id":null,"themoviedb_id":"301139"}}

The ani.zip API (https://api.ani.zip) does not maintain a formal public documentation site, as it is a lightweight, community-maintained REST service built primarily to power anime media managers and streaming clients like Miru. It cross-references anime IDs across major databases and provides episode-level metadata, titles, summaries, and artwork. [1] (/goto?url=CAEScQHEIkXXgqzypcfFe9QEu516ak2i-nCRR2y6mOe8-qPLSrWREIczemb2C8GxP0ZlBI7hbAdEeLOdIDkUPu57Z6ri7cqQKjqrOMcRbrvjkr-qjPugv7J3hy1pPCvXzKWMVdkFHQw0OzeEfGIYS_f88r2u), [2] (/goto?url=CAESegHEIkXXKpnE6Drc3NFRQI8TAIhFZmvyM0puEzhZnwner0Pxt_TcbS0qyHoobVu8TMIZ4G1eZSaqxs_c64AXht2xAamIrG2BvKysPYoWBW-vMlSyL5q0ok-p22p1jMSdeqR3Ab_k4VWbOsbB7ExtG3dzuDVEnZfqU5FK), [3] (/goto?url=CAEScAHEIkXXFEwbuczLYnty103pHorlalJBphKf-JDLR0RF1P5EIfNe2Lpv_9Ee1hOsRSVMH0ShSEHEUdC0MeqJWgx6ZqiEk2jYPTKyeuHZsxHsSKjTJs6UdBfrFc7DbGQxpi4F2pHGySfSn-lJm-kao2c)

Core Endpoint

The API exposes a single primary GET endpoint that requires no authentication or API key: [1] (/goto?url=CAESXgHEIkXXgPxLjwTwPe9GyFfjNuFn_lMytVumrWJ16W6tFIok4vDauYwYiHoHD9WsEba2h46PHtlbyzFMiWqlhZRBcPxs_5HRo9UwjeZV_lb7_0oOutZDDs5ubJg59pQ), [2] (/goto?url=CAEScQHEIkXXgqzypcfFe9QEu516ak2i-nCRR2y6mOe8-qPLSrWREIczemb2C8GxP0ZlBI7hbAdEeLOdIDkUPu57Z6ri7cqQKjqrOMcRbrvjkr-qjPugv7J3hy1pPCvXzKWMVdkFHQw0OzeEfGIYS_f88r2u)
http
GET https://api.ani.zip/mappings
Use code with caution.

Query Parameters

Pass one external database ID as a query parameter to look up an anime entry: [1] (/goto?url=CAEScQHEIkXXgqzypcfFe9QEu516ak2i-nCRR2y6mOe8-qPLSrWREIczemb2C8GxP0ZlBI7hbAdEeLOdIDkUPu57Z6ri7cqQKjqrOMcRbrvjkr-qjPugv7J3hy1pPCvXzKWMVdkFHQw0OzeEfGIYS_f88r2u), [2] (/goto?url=CAESXgHEIkXXgPxLjwTwPe9GyFfjNuFn_lMytVumrWJ16W6tFIok4vDauYwYiHoHD9WsEba2h46PHtlbyzFMiWqlhZRBcPxs_5HRo9UwjeZV_lb7_0oOutZDDs5ubJg59pQ)

Parameter Description Example
anilist_id The numeric ID from AniList ?anilist_id=21
mal_id The numeric ID from MyAnimeList ?mal_id=21
anidb_id The numeric ID from AniDB ?anidb_id=69
kitsu_id The numeric ID from Kitsu ?kitsu_id=12
thetvdb_id The numeric ID from TheTVDB ?thetvdb_id=81797
themoviedb_id The numeric ID from TMDB ?themoviedb_id=37854
imdb_id The tt-prefixed ID from IMDb ?imdb_id=tt0388629

Response Structure

A successful request returns a JSON object containing cross-platform IDs, localized titles, artwork, and an episode dictionary: [1] (/goto?url=CAESegHEIkXXKpnE6Drc3NFRQI8TAIhFZmvyM0puEzhZnwner0Pxt_TcbS0qyHoobVu8TMIZ4G1eZSaqxs_c64AXht2xAamIrG2BvKysPYoWBW-vMlSyL5q0ok-p22p1jMSdeqR3Ab_k4VWbOsbB7ExtG3dzuDVEnZfqU5FK)
• Mappings (mappings). An object containing matching IDs across AniList, MyAnimeList, AniDB, Kitsu, TheTVDB, TMDB, IMDb, Anime-Planet, and LiveChart.
• Titles (titles). A dictionary of series titles keyed by language and script codes (such as en, ja, x-jat, and zh-Hans).
• Images (images). An array of artwork objects (coverType such as Banner, Poster, Fanart, or Clearlogo) with direct image URLs. [1] (/goto?url=CAESegHEIkXXKpnE6Drc3NFRQI8TAIhFZmvyM0puEzhZnwner0Pxt_TcbS0qyHoobVu8TMIZ4G1eZSaqxs_c64AXht2xAamIrG2BvKysPYoWBW-vMlSyL5q0ok-p22p1jMSdeqR3Ab_k4VWbOsbB7ExtG3dzuDVEnZfqU5FK)
• Counts (episodeCount & specialCount). Integers indicating the total number of standard episodes and specials tracked for the entry.
• Episodes (episodes). An object keyed by episode number ("1", "2", "S1", etc.) containing tvdbId, airDate, airDateUtc, runtime, overview, image thumbnail URLs, and localized title objects. [1] (/goto?url=CAESegHEIkXXKpnE6Drc3NFRQI8TAIhFZmvyM0puEzhZnwner0Pxt_TcbS0qyHoobVu8TMIZ4G1eZSaqxs_c64AXht2xAamIrG2BvKysPYoWBW-vMlSyL5q0ok-p22p1jMSdeqR3Ab_k4VWbOsbB7ExtG3dzuDVEnZfqU5FK)

Example Request

bash
curl "https://ani.zip"
Use code with caution.

Usage Notes & Alternatives

• Rate Limits & Reliability. Because api.ani.zip is a free community service without an SLA, clients should cache responses locally and implement fallback logic (such as querying the AniList GraphQL API directly) in case of downtime.
• Open-Source Dataset Alternative. If you need a self-hosted or daily-updated mapping pipeline with a documented schema, check out the AniBridge Mappings Repository, which aggregates ID and episode mappings across AniDB, AniList, MAL, TMDB, TVDB, and IMDb. [1] (/goto?url=CAESqAEBxCJF14LA4ZRgGuIHQ7zHpEpITGaCV4WLtejJEqN00hlZcHxrUl1UPrDYa-d4wmkBV_eqxYl_27-vGK9DxuDIjM9CHhb2MZr8JkwZxVazYes1JpwVDdO-CFSA1qbnkxqntVDB7q7tBqzm5XHcy2hpd5q5iZa9H_Two6dIHXbA3mxRvPslgRkL8vaNEU54vTOTxkuRup44EQ8ZrHqFdcc2lIPeAC2mpl4), [2] (/goto?url=CAESbAHEIkXX4iqbIMSNlBcmVtpenltPzsLLmeRz5dFQushXeIIZPJJQDGv66FSdZSkrTQjUJ3LHIOuUfSSZbtKvLsJhkKjVtNxS1-uDQepNOqDvMOJ2UZ9QBdekA9CroohOpBI4-UfxHzQlHarnVQ)
Would you like a sample JSON response payload or a code snippet (such as JavaScript/TypeScript or Python) showing how to fetch and parse episode metadata from api.ani.zip?
