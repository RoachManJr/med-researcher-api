-- ============================================================
-- Seed data: real archaeologists and scholars of the ancient Mediterranean.
-- Years for careers, roles and affiliations are approximate and meant as
-- sample data for the API — verify before citing anything academically.
-- Coordinates are approximate (shipwreck sites especially).
-- ============================================================
USE med_researchers;

-- Demo user — password: Password123!
INSERT INTO users (first_name, last_name, email, password_hash) VALUES
('Demo', 'User', 'demo@example.com', '$2y$10$GJAWfu6u8BkZ.sZECnqlvu4WCVvIoXzTE7PJEKyc18MwkPtGRqHia');

INSERT INTO researchers
(researcher_id, first_name, last_name, nationality, birth_year, death_year, specialization, active_from, active_to, bio, photo_url, website_url) VALUES
(1,  'Arthur',      'Evans',       'British',  1851, 1941, 'Minoan archaeology',            1878, 1935, 'Excavated the Bronze Age palace at Knossos on Crete and named the Minoan civilization after the legendary King Minos.', NULL, 'https://en.wikipedia.org/wiki/Arthur_Evans'),
(2,  'Heinrich',    'Schliemann',  'German',   1822, 1890, 'Aegean Bronze Age',             1868, 1890, 'Businessman turned excavator who dug at Hisarlik, identifying it as Homeric Troy, and later at Mycenae and Tiryns.', NULL, 'https://en.wikipedia.org/wiki/Heinrich_Schliemann'),
(3,  'Giuseppe',    'Fiorelli',    'Italian',  1823, 1896, 'Roman archaeology',             1847, 1891, 'Directed the Pompeii excavations, introduced systematic methods and the plaster-cast technique for victims of the eruption.', NULL, 'https://en.wikipedia.org/wiki/Giuseppe_Fiorelli'),
(4,  'Amedeo',      'Maiuri',      'Italian',  1886, 1963, 'Roman archaeology',             1908, 1961, 'Long-serving superintendent of antiquities in Campania who led major excavations at Pompeii and Herculaneum.', NULL, 'https://en.wikipedia.org/wiki/Amedeo_Maiuri'),
(5,  'Carl',        'Blegen',      'American', 1887, 1971, 'Aegean Bronze Age',             1911, 1966, 'Re-excavated Troy for the University of Cincinnati and discovered the Mycenaean Palace of Nestor at Pylos with its Linear B archive.', NULL, 'https://en.wikipedia.org/wiki/Carl_Blegen'),
(6,  'Michael',     'Ventris',     'British',  1922, 1956, 'Linear B epigraphy',            1940, 1956, 'Architect and amateur epigrapher who deciphered Linear B, showing it recorded an early form of Greek.', NULL, 'https://en.wikipedia.org/wiki/Michael_Ventris'),
(7,  'John',        'Chadwick',    'British',  1920, 1998, 'Linear B epigraphy',            1946, 1998, 'Cambridge philologist who worked with Ventris on the decipherment of Linear B and wrote its standard account.', NULL, 'https://en.wikipedia.org/wiki/John_Chadwick'),
(8,  'Spyridon',    'Marinatos',   'Greek',    1901, 1974, 'Minoan archaeology',            1919, 1974, 'Proposed that the Thera eruption affected Minoan Crete and excavated the Bronze Age town of Akrotiri on Santorini.', NULL, 'https://en.wikipedia.org/wiki/Spyridon_Marinatos'),
(9,  'George',      'Bass',        'American', 1932, 2021, 'Underwater archaeology',        1960, 2010, 'Pioneer of scientific underwater archaeology, beginning with the Bronze Age wreck at Cape Gelidonya; founded the Institute of Nautical Archaeology.', NULL, 'https://en.wikipedia.org/wiki/George_Bass_(archaeologist)'),
(10, 'Cemal',       'Pulak',       'Turkish',  NULL, NULL, 'Underwater archaeology',        1980, NULL, 'Nautical archaeologist who directed most seasons of the excavation of the Late Bronze Age Uluburun shipwreck.', NULL, 'https://en.wikipedia.org/wiki/Cemal_Pulak'),
(11, 'Kathleen',    'Kenyon',      'British',  1906, 1978, 'Levantine archaeology',         1929, 1978, 'Refined stratigraphic excavation methods and excavated Jericho, revealing its Neolithic settlement layers.', NULL, 'https://en.wikipedia.org/wiki/Kathleen_Kenyon'),
(12, 'Harriet',     'Boyd Hawes',  'American', 1871, 1945, 'Minoan archaeology',            1900, 1936, 'First woman to direct a major excavation in the Aegean, uncovering the Minoan town of Gournia on Crete.', NULL, 'https://en.wikipedia.org/wiki/Harriet_Boyd_Hawes'),
(13, 'Alan',        'Wace',        'British',  1879, 1957, 'Aegean Bronze Age',             1902, 1957, 'Director of the British School at Athens who led excavations at Mycenae over several decades.', NULL, 'https://en.wikipedia.org/wiki/Alan_Wace');

INSERT INTO sites (site_id, name, modern_country, region, civilization, period, latitude, longitude, description) VALUES
(1,  'Knossos',                  'Greece',    'Crete',        'Minoan',      'Bronze Age',           35.298000, 25.163200, 'Largest Bronze Age palace complex on Crete.'),
(2,  'Troy (Hisarlik)',          'Turkey',    'Troad',        'Anatolian / Trojan', 'Bronze Age – Roman', 39.957500, 26.238900, 'Multi-layered tell identified with Homeric Troy.'),
(3,  'Mycenae',                  'Greece',    'Argolis',      'Mycenaean',   'Late Bronze Age',      37.730800, 22.756100, 'Citadel with the Lion Gate and shaft graves.'),
(4,  'Tiryns',                   'Greece',    'Argolis',      'Mycenaean',   'Late Bronze Age',      37.599500, 22.799800, 'Fortified Mycenaean citadel with Cyclopean walls.'),
(5,  'Pompeii',                  'Italy',     'Campania',     'Roman',       'Roman Republic – Empire', 40.748900, 14.484800, 'Roman city buried by the eruption of Vesuvius in 79 CE.'),
(6,  'Herculaneum',              'Italy',     'Campania',     'Roman',       'Roman Empire',         40.805900, 14.347900, 'Roman town preserved under volcanic deposits from Vesuvius.'),
(7,  'Palace of Nestor (Pylos)', 'Greece',    'Messenia',     'Mycenaean',   'Late Bronze Age',      37.027000, 21.695500, 'Mycenaean palace that yielded a large Linear B tablet archive.'),
(8,  'Akrotiri',                 'Greece',    'Santorini',    'Minoan / Cycladic', 'Bronze Age',      36.351700, 25.403300, 'Bronze Age town preserved under volcanic ash from the Thera eruption.'),
(9,  'Cape Gelidonya wreck',     'Turkey',    'Lycia',        'Late Bronze Age seafarers', 'Late Bronze Age', 36.200000, 30.400000, 'Bronze Age shipwreck; first ancient wreck fully excavated on the seabed.'),
(10, 'Uluburun wreck',           'Turkey',    'Lycia',        'Late Bronze Age seafarers', 'Late Bronze Age', 36.130000, 29.690000, 'Richly laden Late Bronze Age merchant ship off the coast near Kaş.'),
(11, 'Jericho (Tell es-Sultan)', 'Palestine', 'Jordan Valley', 'Neolithic / Canaanite', 'Neolithic – Bronze Age', 31.871100, 35.444000, 'One of the oldest continuously inhabited settlements known.'),
(12, 'Gournia',                  'Greece',    'Crete',        'Minoan',      'Bronze Age',           35.108600, 25.792900, 'Well-preserved Minoan town with streets and houses.');

INSERT INTO publications (publication_id, title, year, type, venue, url) VALUES
(1,  'The Palace of Minos at Knossos', 1921, 'book', 'Macmillan', NULL),
(2,  'Ilios: The City and Country of the Trojans', 1880, 'book', 'John Murray', NULL),
(3,  'Mycenae: A Narrative of Researches and Discoveries at Mycenae and Tiryns', 1878, 'book', 'John Murray', NULL),
(4,  'Pompeianarum Antiquitatum Historia', 1860, 'book', 'Naples', NULL),
(5,  'Ercolano: i nuovi scavi (1927–1958)', 1958, 'book', 'Istituto Poligrafico dello Stato', NULL),
(6,  'Troy and the Trojans', 1963, 'book', 'Thames and Hudson', NULL),
(7,  'Evidence for Greek Dialect in the Mycenaean Archives', 1953, 'article', 'Journal of Hellenic Studies', NULL),
(8,  'Documents in Mycenaean Greek', 1956, 'book', 'Cambridge University Press', NULL),
(9,  'The Decipherment of Linear B', 1958, 'book', 'Cambridge University Press', NULL),
(10, 'The Volcanic Destruction of Minoan Crete', 1939, 'article', 'Antiquity', NULL),
(11, 'Cape Gelidonya: A Bronze Age Shipwreck', 1967, 'article', 'Transactions of the American Philosophical Society', NULL),
(12, 'Digging Up Jericho', 1957, 'book', 'Ernest Benn', NULL),
(13, 'Gournia, Vasiliki and Other Prehistoric Sites on the Isthmus of Hierapetra, Crete', 1908, 'book', 'American Exploration Society', NULL),
(14, 'Mycenae: An Archaeological History and Guide', 1949, 'book', 'Princeton University Press', NULL),
(15, 'The Palace of Nestor at Pylos in Western Messenia, Vol. I', 1966, 'book', 'Princeton University Press', NULL),
(16, 'The Bronze Age Shipwreck at Ulu Burun, Turkey: 1985 Campaign', 1988, 'article', 'American Journal of Archaeology', NULL);

INSERT INTO institutions (institution_id, name, type, city, country, website_url) VALUES
(1,  'Ashmolean Museum',                          'museum',     'Oxford',          'United Kingdom', 'https://www.ashmolean.org'),
(2,  'National Archaeological Museum of Naples',  'museum',     'Naples',          'Italy',          NULL),
(3,  'University of Cincinnati',                  'university', 'Cincinnati',      'United States',  'https://www.uc.edu'),
(4,  'American School of Classical Studies at Athens', 'school', 'Athens',         'Greece',         'https://www.ascsa.edu.gr'),
(5,  'University of Cambridge',                   'university', 'Cambridge',       'United Kingdom', 'https://www.cam.ac.uk'),
(6,  'University of Athens',                      'university', 'Athens',          'Greece',         NULL),
(7,  'Texas A&M University',                      'university', 'College Station', 'United States',  'https://www.tamu.edu'),
(8,  'Institute of Nautical Archaeology',         'institute',  'College Station', 'United States',  NULL),
(9,  'UCL Institute of Archaeology',              'institute',  'London',          'United Kingdom', NULL),
(10, 'Smith College',                             'university', 'Northampton',     'United States',  NULL),
(11, 'British School at Athens',                  'school',     'Athens',          'Greece',         'https://www.bsa.ac.uk'),
(12, 'Wellesley College',                         'university', 'Wellesley',       'United States',  NULL);

INSERT INTO researcher_site (researcher_id, site_id, role, start_year, end_year) VALUES
(1, 1,  'Excavation director', 1900, 1931),
(2, 2,  'Excavation director', 1871, 1890),
(2, 3,  'Excavation director', 1876, 1876),
(2, 4,  'Excavation director', 1884, 1885),
(3, 5,  'Director of excavations', 1863, 1875),
(4, 5,  'Superintendent', 1924, 1961),
(4, 6,  'Excavation director', 1927, 1958),
(5, 2,  'Excavation director', 1932, 1938),
(5, 7,  'Excavation director', 1939, 1966),
(8, 8,  'Excavation director', 1967, 1974),
(9, 9,  'Excavation director', 1960, 1960),
(9, 10, 'Excavation director (first season)', 1984, 1984),
(10, 10, 'Excavation director', 1985, 1994),
(11, 11, 'Excavation director', 1952, 1958),
(12, 12, 'Excavation director', 1901, 1904),
(13, 3,  'Excavation director', 1920, 1957);

INSERT INTO researcher_publication (researcher_id, publication_id, author_order) VALUES
(1, 1, 1),
(2, 2, 1),
(2, 3, 1),
(3, 4, 1),
(4, 5, 1),
(5, 6, 1),
(5, 15, 1),
(6, 7, 1), (7, 7, 2),
(6, 8, 1), (7, 8, 2),
(7, 9, 1),
(8, 10, 1),
(9, 11, 1),
(11, 12, 1),
(12, 13, 1),
(13, 14, 1),
(10, 16, 1);

INSERT INTO researcher_institution (researcher_id, institution_id, position, start_year, end_year) VALUES
(1, 1,  'Keeper', 1884, 1908),
(3, 2,  'Director', 1863, 1875),
(4, 2,  'Superintendent', 1924, 1961),
(5, 3,  'Professor', 1927, 1957),
(5, 4,  'Fellow / Assistant Director', 1911, 1927),
(7, 5,  'Lecturer, later Reader', 1952, 1984),
(8, 6,  'Professor', 1939, 1968),
(9, 7,  'Professor', 1980, 2000),
(9, 8,  'Founder', 1973, NULL),
(10, 7, 'Professor', NULL, NULL),
(10, 8, 'Researcher', NULL, NULL),
(11, 9, 'Lecturer', 1948, 1962),
(12, 10, 'Instructor', 1900, 1906),
(12, 12, 'Lecturer', 1920, 1936),
(12, 4, 'Fellow', 1896, 1900),
(13, 11, 'Director', 1914, 1923);
