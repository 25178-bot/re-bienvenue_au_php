<?php
declare(strict_types=1);

/**
 * Contenu initial du musée.
 * 2006 → 2026 : réussites réelles.  2027 → 2046 : « souvenirs du futur » (fiction assumée, signalée dans le site).
 */
return function (PDO $pdo): void {
    $rooms = [
        ['sante',     'Salle Hippocrate', 'Soigner',   'Des molécules aux implants : quarante ans à repousser la maladie.'],
        ['climat',    'Salle Gaïa',       'Réparer',   'Énergie, océans, forêts : comment l\'Humanité a appris à réparer sa maison.'],
        ['espace',    'Salle Galilée',    'Explorer',  'Des ondes invisibles jusqu\'au sol rouge de Mars.'],
        ['esprit',    'Salle Lovelace',   'Comprendre','Machines qui apprennent, langues décodées, savoirs partagés.'],
        ['societe',   'Salle Agora',      'Partager',  'Les idées qui ont changé la façon de vivre ensemble.'],
        ['quotidien', 'Cabinet des choses ordinaires', 'Bricoler', 'Petits objets, grandes conséquences. La collection la plus insolite du musée.'],
    ];
    $st = $pdo->prepare('INSERT INTO rooms(slug,name,verb,tagline,position) VALUES (?,?,?,?,?)');
    $ids = [];
    foreach ($rooms as $i => $r) { $st->execute([...$r, $i]); $ids[$r[0]] = (int) $pdo->lastInsertId(); }

    // [salle, titre, année, auteur·rice·s, résumé, histoire, type, insolite]
    $works = [
        ['societe', 'Le microcrédit récompensé', 2006, 'Muhammad Yunus et la Grameen Bank',
         'Prêter de petites sommes à celles et ceux que les banques ignorent.',
         'En 2006, le prix Nobel de la paix distingue Muhammad Yunus et la Grameen Bank. L\'idée est simple : de très petits prêts, surtout accordés à des femmes, peuvent lancer une activité et sortir une famille de la pauvreté. Le modèle a depuis été copié partout dans le monde, avec ses réussites et ses débats.',
         'aventure', 0],
        ['quotidien', 'Le vélo en libre-service', 2007, 'Ville de Paris (Vélib\')',
         'Des milliers de vélos partagés, empruntables à toute heure.',
         'Lancé en juillet 2007, Vélib\' n\'est pas le premier système de vélos partagés, mais c\'est le premier à cette échelle. Il a prouvé qu\'une grande ville pouvait faire du vélo un transport public — et a inspiré des centaines d\'autres villes.',
         'invention', 1],
        ['quotidien', 'L\'ordinateur à 35 dollars', 2012, 'Fondation Raspberry Pi',
         'Un ordinateur complet de la taille d\'une carte de crédit.',
         'Pensé pour apprendre la programmation à l\'école, le Raspberry Pi s\'est retrouvé dans des stations météo, des robots, des serres connectées et des satellites amateurs. Des millions d\'exemplaires plus tard, il reste le symbole d\'une informatique que l\'on peut bricoler soi-même.',
         'invention', 1],
        ['sante', 'Les ciseaux génétiques CRISPR-Cas9', 2012, 'Emmanuelle Charpentier et Jennifer Doudna',
         'Couper et réparer l\'ADN avec une précision inédite.',
         'En 2012, deux chercheuses montrent qu\'un mécanisme de défense des bactéries peut être programmé pour couper l\'ADN à un endroit choisi. Leur découverte, récompensée par le prix Nobel de chimie en 2020, ouvre la voie à des traitements de maladies génétiques jusque-là incurables.',
         'découverte', 0],
        ['espace', 'Le boson de Higgs', 2012, 'Collaborations ATLAS et CMS, CERN',
         'La particule qui explique pourquoi la matière a une masse.',
         'Prédite en 1964, elle a été observée en 2012 au Grand collisionneur de hadrons, près de Genève. Des milliers de physiciennes et physiciens de dizaines de pays ont travaillé ensemble pendant des années pour cette annonce.',
         'découverte', 0],
        ['espace', 'Curiosity se pose sur Mars', 2012, 'NASA / JPL',
         'Un laboratoire roulant de 900 kg déposé par une grue volante.',
         'Le 6 août 2012, le rover Curiosity atterrit dans le cratère Gale grâce à une « grue céleste » suspendue à des rétrofusées. Il a montré que Mars a autrefois abrité des lacs d\'eau douce capables d\'accueillir la vie.',
         'aventure', 0],
        ['espace', 'Philae se pose sur une comète', 2014, 'Agence spatiale européenne (mission Rosetta)',
         'Après dix ans de voyage, un atterrisseur rebondit sur la comète 67P.',
         'En novembre 2014, le petit robot Philae se détache de la sonde Rosetta et se pose sur une comète filant à plus de 100 000 km/h. Il rebondit, finit coincé à l\'ombre d\'une falaise… mais envoie quand même ses premières mesures. Une première mondiale.',
         'aventure', 1],
        ['espace', 'Les ondes gravitationnelles', 2015, 'Collaborations LIGO et Virgo',
         'Entendre l\'espace-temps vibrer après la collision de deux trous noirs.',
         'Prédites par Einstein un siècle plus tôt, ces ondes sont détectées pour la première fois le 14 septembre 2015. Le signal, émis il y a plus d\'un milliard d\'années, ne déforme les détecteurs que d\'une fraction de la taille d\'un proton.',
         'découverte', 0],
        ['climat', 'L\'Accord de Paris', 2015, '195 délégations réunies à la COP21',
         'Le premier accord climatique universel.',
         'Le 12 décembre 2015, presque tous les pays du monde s\'engagent à limiter le réchauffement « nettement en dessous de 2 °C ». L\'accord ne règle pas tout, mais il fixe un cap commun que chaque pays doit renforcer tous les cinq ans.',
         'aventure', 0],
        ['esprit', 'AlphaGo et le coup 37', 2016, 'DeepMind',
         'Une machine joue un coup de go qu\'aucun humain n\'aurait osé.',
         'En mars 2016, le programme AlphaGo bat Lee Sedol, l\'un des meilleurs joueurs de go au monde. Son 37e coup de la deuxième partie, jugé absurde par les commentateurs, se révèle génial. Les joueurs humains étudient depuis les idées de la machine pour progresser.',
         'aventure', 0],
        ['espace', 'La première image d\'un trou noir', 2019, 'Event Horizon Telescope',
         'Huit radiotélescopes reliés en un œil de la taille de la Terre.',
         'Le 10 avril 2019, le monde découvre l\'ombre du trou noir géant de la galaxie M87, entourée d\'un anneau de lumière. Pour l\'obtenir, des observatoires répartis sur quatre continents ont observé en même temps et combiné leurs données.',
         'découverte', 0],
        ['sante', 'Les vaccins à ARN messager', 2020, 'Katalin Karikó, Drew Weissman et de nombreuses équipes',
         'Apprendre au corps à se défendre en lui envoyant une recette.',
         'Des décennies de recherche, longtemps peu soutenues, ont permis de produire en moins d\'un an des vaccins contre la Covid-19. Katalin Karikó et Drew Weissman ont reçu le prix Nobel de médecine 2023. La technique est désormais étudiée contre d\'autres maladies.',
         'découverte', 0],
        ['esprit', 'AlphaFold et le repliement des protéines', 2020, 'Demis Hassabis, John Jumper et DeepMind',
         'Prédire la forme 3D d\'une protéine à partir de sa séquence.',
         'Un problème vieux de cinquante ans résolu en grande partie par une IA. AlphaFold a prédit la structure de centaines de millions de protéines, mises gratuitement à disposition des chercheurs. Prix Nobel de chimie 2024.',
         'découverte', 0],
        ['climat', 'Le solaire, électricité la moins chère', 2020, 'Des millions d\'ingénieurs, d\'usines et d\'installateurs',
         'En dix ans, le prix des panneaux a été divisé par plus de dix.',
         'En 2020, l\'Agence internationale de l\'énergie décrit l\'électricité solaire comme la moins chère jamais produite dans de nombreux pays. Une révolution faite d\'améliorations patientes plutôt que d\'une seule découverte.',
         'invention', 0],
        ['espace', 'Ingenuity, l\'hélicoptère martien', 2021, 'NASA / JPL',
         'Le premier vol motorisé sur une autre planète.',
         'Le 19 avril 2021, un hélicoptère de 1,8 kg s\'élève dans l\'atmosphère très ténue de Mars. Prévu pour cinq vols, il en a réalisé 72. Un petit bout de toile du premier avion des frères Wright voyageait à son bord.',
         'aventure', 1],
        ['espace', 'Le télescope James Webb', 2021, 'NASA, ESA et Agence spatiale canadienne',
         'Un miroir de 6,5 mètres plié comme un origami.',
         'Lancé par une fusée Ariane 5 le 25 décembre 2021, Webb a dû se déplier seul dans l\'espace, sans aucune possibilité de réparation. Ses images des premières galaxies de l\'Univers ont émerveillé le monde.',
         'invention', 0],
        ['climat', 'L\'ignition de la fusion', 2022, 'National Ignition Facility, Laboratoire Lawrence Livermore',
         'Pour la première fois, une réaction de fusion produit plus d\'énergie qu\'elle n\'en reçoit.',
         'Le 5 décembre 2022, 192 lasers compriment une minuscule capsule d\'hydrogène. La réaction libère plus d\'énergie que celle apportée par les lasers. Une étape symbolique vers une énergie abondante et bas carbone.',
         'découverte', 0],
        ['sante', 'Remarcher grâce à un pont numérique', 2023, 'Grégoire Courtine, Jocelyne Bloch (EPFL, CHUV) et Clinatec',
         'Un implant relie la pensée à la moelle épinière.',
         'En 2023, un homme paralysé depuis un accident de vélo remarche en pensant simplement à marcher. Des implants lisent son intention dans le cerveau et stimulent la moelle épinière sous la blessure.',
         'invention', 0],
        ['climat', 'Le traité de la haute mer', 2023, 'Nations unies',
         'Protéger les deux tiers de l\'océan qui n\'appartiennent à personne.',
         'Après près de vingt ans de négociations, les États adoptent en 2023 un traité pour créer des aires marines protégées en haute mer. L\'océan, longtemps « zone de personne », devient enfin un bien commun à préserver.',
         'aventure', 0],

        // ---------- Souvenirs du futur (fiction) ----------
        ['climat', 'Le dessalinisateur de poche', 2029, 'Collectif Goutte, Nouakchott et Marseille',
         'Une gourde qui rend l\'eau de mer potable au soleil.',
         'Souvenir du futur : une membrane imprimée et une simple lentille solaire suffisent à produire deux litres d\'eau douce par jour. Fabriquée librement dans des ateliers de quartier, elle se répand d\'abord sur les côtes sahéliennes.',
         'invention', 1],
        ['quotidien', 'La chaussure qui recharge le téléphone', 2030, 'Atelier des Pas-Perdus, Lyon',
         'Dix mille pas, une batterie pleine.',
         'Souvenir du futur : une semelle piézoélectrique transforme chaque pas en électricité. L\'objet est d\'abord moqué, puis adopté par les facteurs, les randonneuses et les secouristes en zone sans réseau.',
         'invention', 1],
        ['sante', 'Le vaccin universel contre la grippe', 2031, 'Consortium public international',
         'Une seule injection pour toutes les grippes.',
         'Souvenir du futur : en ciblant une partie du virus qui ne change presque jamais, les chercheurs mettent fin à la course annuelle aux nouveaux vaccins. Les brevets sont mis en commun dès le premier jour.',
         'découverte', 0],
        ['climat', 'Le Grand Recyclage', 2033, 'Réseau d\'usines enzymatiques coopératives',
         'Des enzymes qui digèrent le plastique à l\'échelle industrielle.',
         'Souvenir du futur : inspirées d\'une bactérie découverte en 2016 dans une décharge japonaise, des enzymes améliorées décomposent les bouteilles en briques de base réutilisables à l\'infini.',
         'invention', 0],
        ['esprit', 'La traduction universelle hors ligne', 2034, 'Communauté du logiciel libre Babel',
         'Parler à n\'importe qui, sans connexion, dans 4 000 langues.',
         'Souvenir du futur : un modèle assez léger pour tenir dans un téléphone traduit en temps réel, y compris des langues rares, enregistrées avec et par leurs locuteurs.',
         'invention', 0],
        ['esprit', 'Le langage des cachalots', 2035, 'Projet international d\'écoute des océans',
         'Les premières « phrases » de cachalots enfin comprises.',
         'Souvenir du futur : après des années d\'écoute patiente, les chercheurs identifient des noms propres dans les clics des cachalots. L\'Humanité découvre qu\'elle n\'est pas seule à se donner des noms.',
         'découverte', 1],
        ['espace', 'Premier équipage sur Mars', 2036, 'Mission internationale Ares',
         'Six astronautes, cinq pays, un pas rouge.',
         'Souvenir du futur : après huit mois de voyage, l\'équipage pose le pied sur Mars. Le premier message envoyé vers la Terre est un dessin d\'enfant emporté dans une poche de combinaison.',
         'aventure', 0],
        ['societe', 'Le droit à la réparation universel', 2038, 'Mobilisation citoyenne mondiale',
         'Tout objet vendu doit pouvoir être réparé.',
         'Souvenir du futur : pièces détachées, schémas et outils deviennent obligatoires. Les ateliers de réparation remplacent peu à peu les décharges électroniques.',
         'aventure', 0],
        ['climat', 'Les cités-forêts', 2039, 'Mille villes jumelées',
         'Un milliard d\'arbres plantés dans les villes.',
         'Souvenir du futur : toits, cours d\'école et parkings deviennent des forêts. Les étés caniculaires y sont plusieurs degrés plus frais.',
         'aventure', 0],
        ['climat', 'La fusion compacte sur le réseau', 2041, 'Coopération européenne et asiatique',
         'Le premier quartier alimenté par une centrale à fusion.',
         'Souvenir du futur : vingt ans après l\'ignition de 2022, une centrale compacte envoie son premier mégawatt sur un réseau public.',
         'invention', 0],
        ['sante', 'La fin du paludisme', 2042, 'Organisation mondiale de la santé et des milliers d\'agents de santé',
         'Une maladie millénaire déclarée éradiquée.',
         'Souvenir du futur : vaccins, moustiquaires, diagnostics rapides et surtout des agents de santé de village viennent à bout d\'une maladie qui tuait des centaines de milliers de personnes chaque année.',
         'aventure', 0],
        ['esprit', 'La Bibliothèque commune', 2044, 'Bibliothécaires du monde entier',
         'Tout le savoir public, accessible à toutes et tous, dans sa langue.',
         'Souvenir du futur : un service public mondial rassemble, vérifie et traduit les connaissances ouvertes. Chacun peut y poser une question et remonter jusqu\'aux sources.',
         'invention', 0],
        ['quotidien', 'Le béton qui respire', 2045, 'Bâtisseurs de la filière bas carbone',
         'Un matériau de construction qui capture plus de CO₂ qu\'il n\'en émet.',
         'Souvenir du futur : un liant à base de minéraux et d\'algues durcit en absorbant le carbone de l\'air. Les bâtiments deviennent des puits de carbone.',
         'invention', 0],
        ['quotidien', 'La 40e Nuit de l\'Info', 2046, 'Les Nuitudiants de 2046',
         'Vingt ans après, on code toujours jusqu\'au lever du soleil.',
         'Souvenir du futur : en 2046, la Nuit de l\'Info fête sa 40e édition. Le sujet ? Construire le musée des réussites de 2046 à 2086. Certaines habitudes ne changent pas : la pizza froide à 4 h du matin en fait partie.',
         'aventure', 1],
    ];

    $st = $pdo->prepare('INSERT INTO works(slug,room_id,title,year,inventor,summary,story,kind,curio) VALUES (?,?,?,?,?,?,?,?,?)');
    $wid = [];
    foreach ($works as [$room, $title, $year, $who, $sum, $story, $kind, $curio]) {
        $slug = slugify($title);
        $st->execute([$slug, $ids[$room], $title, $year, $who, $sum, $story, $kind, $curio]);
        $wid[$slug] = (int) $pdo->lastInsertId();
    }

    // [slug œuvre, question, a, b, c, bonne réponse]
    $quiz = [
        ['les-ciseaux-genetiques-crispr-cas9', 'Que permettent de faire les « ciseaux génétiques » CRISPR-Cas9 ?', 'Couper l\'ADN à un endroit précis', 'Photographier un atome', 'Mesurer la température des étoiles', 'a'],
        ['les-ondes-gravitationnelles', 'Qui avait prédit les ondes gravitationnelles un siècle avant leur détection ?', 'Marie Curie', 'Albert Einstein', 'Isaac Newton', 'b'],
        ['l-accord-de-paris', 'L\'Accord de Paris vise à limiter le réchauffement…', 'à 5 °C', 'nettement en dessous de 2 °C', 'à 0 °C exactement', 'b'],
        ['philae-se-pose-sur-une-comete', 'Sur quoi le robot Philae s\'est-il posé en 2014 ?', 'Une comète', 'La Lune', 'Vénus', 'a'],
        ['ingenuity-l-helicoptere-martien', 'Combien de vols l\'hélicoptère Ingenuity a-t-il réalisés sur Mars ?', '5', '72', '1 000', 'b'],
        ['le-telescope-james-webb', 'Quelle fusée a lancé le télescope James Webb ?', 'Ariane 5', 'Saturn V', 'Soyouz', 'a'],
        ['alphago-et-le-coup-37', 'À quel jeu AlphaGo a-t-il battu Lee Sedol ?', 'Aux échecs', 'Au go', 'Au poker', 'b'],
        ['le-velo-en-libre-service', 'En quelle année Vélib\' a-t-il été lancé à Paris ?', '1997', '2007', '2017', 'b'],
        ['les-vaccins-a-arn-messager', 'Quelle chercheuse a reçu le Nobel 2023 pour ses travaux sur l\'ARN messager ?', 'Katalin Karikó', 'Emmanuelle Charpentier', 'Ada Lovelace', 'a'],
        ['la-premiere-image-d-un-trou-noir', 'La première image d\'un trou noir montre celui de la galaxie…', 'M87', 'Andromède', 'La Voie lactée', 'a'],
        ['l-ordinateur-a-35-dollars', 'Quel est l\'objectif initial du Raspberry Pi ?', 'Jouer aux jeux vidéo', 'Apprendre la programmation à l\'école', 'Miner des cryptomonnaies', 'b'],
        ['la-40e-nuit-de-l-info', 'Quelle édition de la Nuit de l\'Info a lieu en 2046 ?', 'La 20e', 'La 30e', 'La 40e', 'c'],
    ];
    $st = $pdo->prepare('INSERT INTO quiz(work_id,question,a,b,c,answer) VALUES (?,?,?,?,?,?)');
    foreach ($quiz as [$slug, $q, $a, $b, $c, $ans]) $st->execute([$wid[$slug] ?? null, $q, $a, $b, $c, $ans]);

    $st = $pdo->prepare('INSERT INTO guestbook(author,message,era,created_at) VALUES (?,?,?,?)');
    $st->execute(['Inès, 2046', 'Je suis revenue voir la salle Galilée avec ma fille. Elle ne croit pas qu\'en 2021 on fêtait un hélicoptère de 1,8 kg !', '2046', '2046-06-14 15:20:00']);
    $st->execute(['Lucas', 'La salle des choses ordinaires est ma préférée. Vive la chaussure qui recharge le téléphone.', '2026', '2026-12-03 22:41:00']);
    $st->execute(['Une Nuitudiante', 'Il est 3 h du matin, mes souvenirs du futur s\'effacent, mais le quiz m\'a sauvée.', '2026', '2026-12-04 03:02:00']);

    $pdo->prepare('INSERT INTO curators(login,hash) VALUES (?,?)')
        ->execute(['conservateur', password_hash('Nuit2046!', PASSWORD_DEFAULT)]);
};
