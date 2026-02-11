

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";




CREATE TABLE `client` (
  `CCUST` varchar(10) NOT NULL,
  `CNME` varchar(150) NOT NULL,
  `CSAL` varchar(10) NOT NULL,
  `CREF05` varchar(10) DEFAULT NULL,
  `type_client` enum('LOCM','LOCH','EXP') DEFAULT 'LOCM',
  `actif` tinyint(1) DEFAULT 1,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



INSERT INTO `client` (`CCUST`, `CNME`, `CSAL`, `CREF05`, `type_client`, `actif`, `date_creation`) VALUES
('100004', 'CLUB MEDITERRANEE', '100004', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100012', 'HGR VERBEELEN ET CIE', '100035', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100024', 'MENAGE HEUREUX SA', '100024', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100032', 'FLIBA', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100033', 'INBACORP', '100014', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100035', 'MICHIELOTTO PORCELLANE CRISTAL', '100008', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100040', 'AIR ALGERIE CATERING SPA', '100024', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100112', 'PIFFAUT', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100113', 'FORTUNE', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100114', 'ROCHE FORTUNE', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100121', 'LES ABRASIFS DU MIDI', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100125', 'DITTA LEONE LIMENTANI SRL', '100002', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100134', 'CONRAN SHOP', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100139', 'BARNEYS JAPON LTD', '100020', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100152', 'BADKOOK CORPORATION', '100014', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100159', 'STE LYBIENNE ART MEN ELEC', '100014', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100160', 'MR ALI CHAOUCH DAKAR', '100024', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100164', 'ROYAL AIR MAROC', '100024', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100166', 'ESPINO TRADING', '100014', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100185', 'PROCASA', '100008', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100189', 'ARTS AFFAIRES', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100193', 'ABRIL IMPORT SL', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100198', 'SALAISONS DU RUISSEAU', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100217', 'ARTEMISIA', '100012', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100221', 'MAKNAN SA', '100011', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('100224', 'TONINELLI SPA', '100008', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('109999', 'CLIENTS DETAIL S A', '100004', 'EXP', 'EXP', 1, '2026-01-17 16:58:14'),
('2', 'eya', '6362', NULL, 'LOCM', 0, '2026-01-19 12:46:08'),
('30019', 'STE DEYMA', '400003', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('30285', 'MAISON FARIDA', '400003', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('50004', 'HOTEL HANNIBAL PALACE', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50006', 'HOTEL MARHABA', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50007', 'HOTEL TOURKHALEF', '210007', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50010', 'HOTEL EZ ZAHRA', '210016', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50017', 'HOTEL SALEM', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50018', 'RIADH PALMS HOTEL', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50029', 'HOTEL AFRICA', '210017', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50030', 'S H T MARHABA SHERATON', '210017', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50031', 'HOTEL MEDITERRANEE', '210007', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50034', 'HOTEL HILL DIAR', '210009', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50038', 'HOTEL DU LAC', '210006', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50039', 'HOTEL HAMMAMET', '230001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('50042', 'HOTEL LE SULTAN', '210007', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50043', 'STE DEVELOP TOURIST SAHARIEN', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50046', 'HOTEL NOZHA BEACH', '210007', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50048', 'HOTEL HOUDA EL MONASTIR', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50054', 'CLINIQUE EL BASSATINE', '210016', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50060', 'HOTEL KARIM', '210008', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50061', 'HOTEL NOVOTEL SYPHAX', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50066', 'HOTEL SAHARA PALACE - NEFTA', '210004', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50083', 'CIE IMMOB ET TOURISTIQUE', '210006', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50109', 'OASIS MARINE OUAMARIT', '210001', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50110', 'HOTEL OASIS TOZEUR', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50145', 'HOTEL LES SIRENES', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50156', 'ZARZIS HOTEL', '210004', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50166', 'ULYSSE S A', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50170', 'HARRY CLUB', '230001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('50177', 'HOTEL CLUB AL JAZIRA BEACH SPA', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50184', 'HOTEL MAMOUN', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50210', 'HOTEL DJERBA HOLIDAYS', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50220', 'HOTEL LE SAHARA DOUZ', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50232', 'HOTEL RYM BEACH DJERBA', '230001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('50251', 'HOTEL DAR MIDOUN DJERBA', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50252', 'HOTEL TAMERZA PALACE', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50253', 'STE MEHARI BEACH', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50254', 'HOTEL JERBA PLAZA', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50255', 'HOTEL YADIS DJERBA', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50260', 'HOTEL L OASIS KEBILI', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50261', 'HOTEL BEL HORIZON', '230001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('50271', 'STE PROMOTION APPART H SINA', '230001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('50272', 'HOTEL DJERBA JASMINA', '210014', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50279', 'TOUMANA CLUB', '230001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('50304', 'BELLEVUE PARK', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50310', 'IMPERIAL MARHABA SOUSSE', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50374', 'MARHABA CLUB SOUSE', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50377', 'CLUB MIRAMAR', '210009', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50378', 'HOTEL OLYMPIC', '210002', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('50401', 'HOTEL ELOLF', '210007', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('60284', 'CITE UNIVERSITAIRE RAS TABIA', '210001', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('61570', 'BEN JEDIDA TAOUFIK', '210019', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('70004', 'SGS TOUTA', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70008', 'STE MAGASIN GENERAL', '220014', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70012', 'ETS FKILI AMOR', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70016', 'STE SEMI', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70019', 'SOCIETE RABIA', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70026', 'SELECTA CADEAUX', '230002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70027', 'MONOPRIX', '220001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70037', 'STE SFAX PORCELAINE', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70078', 'STE LE PASSAGE', '230001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70085', 'PALAIS DES LUMIERE', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70134', 'CENTRALE MAGASIN GENERAL', '220011', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70152', 'STE BIENS D EQUIPEMENT HOTELIE', '210007', 'LOCH', 'LOCH', 1, '2026-01-17 16:58:14'),
('70163', 'ETS MENDHER HABIB', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70164', 'STE L ELEGANCE', '230001', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70191', 'UNIPRIX', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70249', 'STE TUNISIENNE D ART DE TABLE', '230002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70408', 'UHD CARREFOUR', '220002', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('70430', 'STE COMMER DISTRIB NABEL SCDN', '220003', 'LOCM', 'LOCM', 1, '2026-01-17 16:58:14'),
('CLI-0100', 'eya', '100002', '+216241046', 'LOCM', 0, '2026-02-06 13:20:32');



CREATE TABLE `commande_detail` (
  `HORD` varchar(20) NOT NULL,
  `ligne` int(11) NOT NULL,
  `code_article` varchar(50) NOT NULL,
  `qte_commande` int(11) DEFAULT 0,
  `qte_livree` int(11) DEFAULT 0,
  `unite` varchar(10) DEFAULT 'PC',
  `prix` decimal(10,2) DEFAULT NULL,
  `gamme` varchar(20) DEFAULT NULL,
  `designation` varchar(200) DEFAULT NULL,
  `CCUST` varchar(10) DEFAULT NULL,
  `famille` varchar(20) DEFAULT NULL,
  `taux_avancement` int(11) DEFAULT 0,
  `qte_blanc_10` int(11) DEFAULT 0,
  `qte_dec_20` int(11) DEFAULT 0,
  `qte_magasin_30` int(11) DEFAULT 0,
  `qte_decoration_35` int(11) DEFAULT 0,
  `qte_filet_65` int(11) DEFAULT 0,
  `qte_lust_45` int(11) DEFAULT 0,
  `qte_putois_40` int(11) DEFAULT 0,
  `qte_four_70` int(11) DEFAULT 0,
  `qte_retirage_80` int(11) DEFAULT 0,
  `qte_emballage_85` int(11) DEFAULT 0,
  `qte_pal_90` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



INSERT INTO `commande_detail` (`HORD`, `ligne`, `code_article`, `qte_commande`, `qte_livree`, `unite`, `prix`, `gamme`, `designation`, `CCUST`, `famille`, `taux_avancement`, `qte_blanc_10`, `qte_dec_20`, `qte_magasin_30`, `qte_decoration_35`, `qte_filet_65`, `qte_lust_45`, `qte_putois_40`, `qte_four_70`, `qte_retirage_80`, `qte_emballage_85`, `qte_pal_90`) VALUES
('560004', 1, '5300729T264900F', 84, 0, 'PC', 10000.00, 'CA', 'P.R.CREUX FLEUR DE CHAMPS VERT', '70408', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560004', 2, '5301824T264900F', 132, 0, 'PC', 10000.00, 'CA', 'RAVIER FLEUR DE CHAMPS VERT', '70408', 'ARTAR', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560008', 1, 'C183107043SM621', 200, 0, 'PC', 10000.00, '95', 'COFFRET DF/C ROSE G2-B1', '30285', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560008', 2, 'C266000052SM621', 100, 0, 'PC', 10000.00, '95', 'COFFRET CIRCULAIRE ROSE G2-1', '30285', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560008', 3, 'C187040036SM302', 200, 0, 'PC', 10000.00, '95', 'COFFRET 5 PCS 187x40x36 FARIDA', '30285', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560010', 1, '0004526C000000B', 1500, 0, 'PC', 10000.00, '20', 'PORTE BOUGIE PM BLANC', '70249', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560010', 2, '0004540C000000A', 1000, 0, 'PC', 10000.00, '20', 'PORTE BOUGIE GM BLANC', '70249', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560014', 1, '8103309T641930F', 150, 0, 'PC', 10000.00, '20', 'TASSE EXPRESSO FOLLIA', '61570', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560014', 2, '8103413T641930F', 150, 0, 'PC', 10000.00, '20', 'SOUS TASSE MOKA FOLLIA', '61570', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
('560014', 3, '8103322T641930F', 120, 0, 'PC', 10000.00, '20', 'TASSE FOLLIA', '61570', 'ARTIN', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0);



CREATE TABLE `commande_entete` (
  `HID` varchar(10) DEFAULT 'CH',
  `HORD` varchar(20) NOT NULL,
  `HEDTE` date NOT NULL,
  `HCUST` varchar(10) NOT NULL,
  `HLINS` int(11) DEFAULT 0,
  `HDTOT` decimal(15,2) DEFAULT 0.00,
  `HSAL` varchar(10) NOT NULL,
  `HCPO` varchar(100) DEFAULT NULL,
  `HNAME` varchar(200) DEFAULT NULL,
  `HPTOT` int(11) DEFAULT 0,
  `HSDTE` date DEFAULT NULL,
  `HBTOT` decimal(15,2) DEFAULT 0.00,
  `HOTDS` decimal(15,2) DEFAULT 0.00,
  `CHTAXA` decimal(15,2) DEFAULT 0.00,
  `statut` enum('En attente','En production','Terminée','Livrée') DEFAULT 'En attente',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



INSERT INTO `commande_entete` (`HID`, `HORD`, `HEDTE`, `HCUST`, `HLINS`, `HDTOT`, `HSAL`, `HCPO`, `HNAME`, `HPTOT`, `HSDTE`, `HBTOT`, `HOTDS`, `CHTAXA`, `statut`, `created_at`) VALUES
('CH', '560004', '2026-01-03', '70408', 2, 2936232.00, '220002', 'PREV CA', 'UHD CARREFOUR', 216, '2026-01-10', 2936232.00, 0.00, 359532.00, 'En production', '2026-01-17 16:58:15'),
('CH', '560008', '2026-01-03', '30285', 5, 7896483.00, '400003', 'A4682 02-01-26', 'MAISON FARIDA', 850, '2026-02-28', 7896483.00, 0.00, 1326483.00, 'En attente', '2026-01-17 16:58:15'),
('CH', '560010', '2026-01-05', '70249', 2, 9263644.00, '230002', 'BOUGIES', 'STE TUNISIENNE D ART DE TABLE', 2500, '2026-01-15', 9263644.00, 0.00, 1556144.00, 'Terminée', '2026-01-17 16:58:15'),
('CH', '560014', '2026-01-06', '61570', 22, 10607941.00, '210019', 'B CDE', 'BEN JEDIDA TAOUFIK', 1140, '2026-02-06', 10607941.00, 0.00, 1657741.00, 'En production', '2026-01-17 16:58:15'),
('CH', '560022', '2026-01-06', '30019', 8, 9580430.00, '400003', 'DU 06/01/2026', 'STE DEYMA', 1800, '2026-02-28', 9580430.00, 419530.00, 1609360.00, 'En production', '2026-01-17 16:58:15');



CREATE TABLE `commercial` (
  `SSAL` varchar(10) NOT NULL,
  `SNAME` varchar(100) NOT NULL,
  `actif` tinyint(1) DEFAULT 1,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



INSERT INTO `commercial` (`SSAL`, `SNAME`, `actif`, `date_creation`) VALUES
('100002', 'Amara Rahdia', 1, '2026-01-17 16:58:14'),
('100004', 'Rym Chenoufi', 1, '2026-01-17 16:58:14'),
('100008', 'Commercial 100008', 1, '2026-01-17 16:58:14'),
('100011', 'Commercial 100011', 1, '2026-01-17 16:58:14'),
('100012', 'Commercial 100012', 1, '2026-01-17 16:58:14'),
('100014', 'Commercial 100014', 1, '2026-01-17 16:58:14'),
('100020', 'Commercial 100020', 1, '2026-01-17 16:58:14'),
('100024', 'MOHAMED CHAWKI BEN SAID', 1, '2026-01-17 16:58:14'),
('100035', 'Commercial 100035', 1, '2026-01-17 16:58:14'),
('100043', 'MOEMEN DOGHRI', 1, '2026-01-17 16:58:14'),
('100046', 'HADHEMI BEN SAID', 1, '2026-01-17 16:58:14'),
('100047', 'MAJDI BRADAI', 1, '2026-01-17 16:58:14'),
('100051', 'ASMA GHARSSALI', 1, '2026-01-17 16:58:14'),
('100053', 'WEJDEN ELMATERI', 1, '2026-01-17 16:58:14'),
('100054', 'GHOFRANE ZAYENI', 1, '2026-01-17 16:58:14'),
('123456', 'ameni', 0, '2026-01-19 11:41:04'),
('2', 'klk', 0, '2026-01-19 11:23:02'),
('210001', 'Commercial 210001', 1, '2026-01-17 16:58:14'),
('210002', 'Commercial 210002', 1, '2026-01-17 16:58:14'),
('210004', 'Commercial 210004', 1, '2026-01-17 16:58:14'),
('210006', 'Commercial 210006', 1, '2026-01-17 16:58:14'),
('210007', 'NACEUR KERKENI', 1, '2026-01-17 16:58:14'),
('210008', 'Commercial 210008', 1, '2026-01-17 16:58:14'),
('210009', 'Commercial 210009', 1, '2026-01-17 16:58:14'),
('210014', 'ADEL OUNIS JERBI', 1, '2026-01-17 16:58:14'),
('210016', 'Commercial 210016', 1, '2026-01-17 16:58:14'),
('210017', 'HASSEN DHAKLAOUI', 1, '2026-01-17 16:58:14'),
('210018', 'SALHA CHERIF', 1, '2026-01-17 16:58:14'),
('210019', 'ZIED BOUKHAIATIA', 1, '2026-01-17 16:58:14'),
('220001', 'Ben Oun Mounir', 1, '2026-01-17 16:58:14'),
('220002', 'Commercial 220002', 1, '2026-01-17 16:58:14'),
('220003', 'Commercial 220003', 1, '2026-01-17 16:58:14'),
('220011', 'Commercial 220011', 1, '2026-01-17 16:58:14'),
('220014', 'SOFIENE NAIMI', 1, '2026-01-17 16:58:14'),
('220015', 'AICHA ALAYA', 1, '2026-01-17 16:58:14'),
('230001', 'Commercial 230001', 1, '2026-01-17 16:58:14'),
('230002', 'Kamilia Kochta', 1, '2026-01-17 16:58:14'),
('400003', 'ZIED BOUKHAIATIA', 1, '2026-01-17 16:58:14'),
('6362', 'Msalmi', 1, '2026-01-19 11:22:06'),
('9642', 'boughanmi eya', 0, '2026-01-19 11:21:11'),
('999999', 'DIVERS', 1, '2026-01-17 16:58:14');


CREATE TABLE `gamme` (
  `id_gamme` int(11) NOT NULL,
  `code_gamme` varchar(10) NOT NULL,
  `nom_gamme` varchar(100) NOT NULL,
  `ordre` int(11) NOT NULL,
  `couleur` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



INSERT INTO `gamme` (`id_gamme`, `code_gamme`, `nom_gamme`, `ordre`, `couleur`) VALUES
(1, 'BL10', 'Blanc 10', 1, '#f8f9fa'),
(2, 'DC20', 'Décal 20', 2, '#007bff'),
(3, 'MG30', 'Magasin 30', 3, '#6c757d'),
(4, 'DC135', 'Décoration 135', 4, '#ffc107'),
(5, 'FL65', 'Filet 65', 5, '#28a745'),
(6, 'LU45', 'Lustrage 45', 6, '#17a2b8'),
(7, 'PU40', 'Putoisage 40', 7, '#20c997'),
(8, 'FO70', 'Four 70', 8, '#fd7e14'),
(9, 'RE80', 'Retirage 80', 9, '#dc3545'),
(10, 'EM85', 'Emballage 85', 10, '#6f42c1'),
(11, 'PA90', 'P.A.L 90', 11, '#6610f2');


CREATE TABLE `utilisateurs` (
  `id_utilisateur` int(11) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('admin','commercial','client') NOT NULL,
  `code_commercial` varchar(10) DEFAULT NULL,
  `code_client` varchar(10) DEFAULT NULL,
  `actif` tinyint(1) DEFAULT 1,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO `utilisateurs` (`id_utilisateur`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `code_commercial`, `code_client`, `actif`, `date_creation`) VALUES
(1, 'Admin', 'System', 'admin@tp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, NULL, 1, '2026-01-17 16:58:15'),
(2, 'Naïmi', 'Sofiene', 'sofiene.naimi@tp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'commercial', '220014', NULL, 1, '2026-01-17 16:58:15'),
(3, 'Ben Said', 'Mohamed', 'mohamed.bensaid@tp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'commercial', '100024', NULL, 1, '2026-01-17 16:58:15'),
(4, 'Carrefour', 'UHD', 'carrefour@client.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NULL, '70408', 1, '2026-01-17 16:58:15'),
(5, 'Farida', 'Maison', 'farida@client.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NULL, '30285', 1, '2026-01-17 16:58:15'),
(6, 'Table', 'Art Tunisien', 'art@client.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', NULL, '70249', 1, '2026-01-17 16:58:15'),
(7, 'Boukhaiatia', 'Zied', 'zied@ts.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'commercial', '400003', '30285', 1, '2026-01-20 18:45:59'),
(8, 'boughanmi', 'eya', 'eyaboughanmi1000@gmail.com', '$2y$12$3FrmTZE3qJ4AOFVc5TBGc.JjPbKLUiXwPb0y7kO2yLpdnPQSVnphu', 'client', NULL, 'CLI-0100', 0, '2026-02-06 13:20:32');


CREATE TABLE `vue_suivi_commandes` (
);


DROP TABLE IF EXISTS `vue_suivi_commandes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`eya`@`%` SQL SECURITY DEFINER VIEW `vue_suivi_commandes`  AS SELECT `ce`.`HORD` AS `numero_commande`, `ce`.`HEDTE` AS `date_commande`, `ce`.`HSDTE` AS `date_livraison_prevue`, `cl`.`CNME` AS `client`, `com`.`SNAME` AS `commercial`, `cd`.`ligne` AS `ligne`, `cd`.`code_article` AS `code_article`, `cd`.`designation` AS `designation`, `cd`.`gamme` AS `gamme`, `cd`.`qte_commande` AS `qte_commande`, `cd`.`qte_blanc_10` AS `qte_blanc_10`, `cd`.`qte_dec_20` AS `qte_dec_20`, `cd`.`qte_magasin_30` AS `qte_magasin_30`, `cd`.`qte_decoration_135` AS `qte_decoration_135`, `cd`.`qte_filet_65` AS `qte_filet_65`, `cd`.`qte_lust_45` AS `qte_lust_45`, `cd`.`qte_putois_40` AS `qte_putois_40`, `cd`.`qte_four_70` AS `qte_four_70`, `cd`.`qte_retirage_80` AS `qte_retirage_80`, `cd`.`qte_emballage_85` AS `qte_emballage_85`, `cd`.`qte_pal_90` AS `qte_pal_90`, `ce`.`statut` AS `statut`, `ce`.`HDTOT` AS `montant_total` FROM (((`commande_entete` `ce` join `client` `cl` on(`ce`.`HCUST` = `cl`.`CCUST`)) join `commercial` `com` on(`ce`.`HSAL` = `com`.`SSAL`)) join `commande_detail` `cd` on(`ce`.`HORD` = `cd`.`HORD`)) ;


ALTER TABLE `client`
  ADD PRIMARY KEY (`CCUST`),
  ADD KEY `CSAL` (`CSAL`);


ALTER TABLE `commande_detail`
  ADD PRIMARY KEY (`HORD`,`ligne`),
  ADD KEY `CCUST` (`CCUST`);


ALTER TABLE `commande_entete`
  ADD PRIMARY KEY (`HORD`),
  ADD KEY `HCUST` (`HCUST`),
  ADD KEY `HSAL` (`HSAL`);


ALTER TABLE `commercial`
  ADD PRIMARY KEY (`SSAL`);


ALTER TABLE `gamme`
  ADD PRIMARY KEY (`id_gamme`),
  ADD UNIQUE KEY `code_gamme` (`code_gamme`);


ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id_utilisateur`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `code_commercial` (`code_commercial`),
  ADD KEY `code_client` (`code_client`);



ALTER TABLE `gamme`
  MODIFY `id_gamme` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;


ALTER TABLE `utilisateurs`
  MODIFY `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;




ALTER TABLE `client`
  ADD CONSTRAINT `client_ibfk_1` FOREIGN KEY (`CSAL`) REFERENCES `commercial` (`SSAL`);


ALTER TABLE `commande_detail`
  ADD CONSTRAINT `commande_detail_ibfk_1` FOREIGN KEY (`HORD`) REFERENCES `commande_entete` (`HORD`) ON DELETE CASCADE,
  ADD CONSTRAINT `commande_detail_ibfk_2` FOREIGN KEY (`CCUST`) REFERENCES `client` (`CCUST`);


ALTER TABLE `commande_entete`
  ADD CONSTRAINT `commande_entete_ibfk_1` FOREIGN KEY (`HCUST`) REFERENCES `client` (`CCUST`),
  ADD CONSTRAINT `commande_entete_ibfk_2` FOREIGN KEY (`HSAL`) REFERENCES `commercial` (`SSAL`);


ALTER TABLE `utilisateurs`
  ADD CONSTRAINT `utilisateurs_ibfk_1` FOREIGN KEY (`code_commercial`) REFERENCES `commercial` (`SSAL`),
  ADD CONSTRAINT `utilisateurs_ibfk_2` FOREIGN KEY (`code_client`) REFERENCES `client` (`CCUST`);
COMMIT;

