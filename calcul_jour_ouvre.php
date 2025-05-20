<?php
require 'configue.php';

class CalculJoursOuvres {
    private $pdo;
    private $cache = [];
    private $cache_duration = 3600; // 1 heure
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Récupère tous les jours fériés pour une année donnée avec mise en cache
     * @param int $annee L'année pour laquelle récupérer les jours fériés
     * @return array Liste des jours fériés
     */
    public function getJoursFeries($annee) {
        $cache_key = "jours_feries_{$annee}";
        
        // Vérifier le cache
        if (isset($this->cache[$cache_key]) && 
            (time() - $this->cache[$cache_key]['timestamp']) < $this->cache_duration) {
            return $this->cache[$cache_key]['data'];
        }
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM system_jour_ferie 
                WHERE (est_recurrent = 1) OR (annee = ?)
                ORDER BY mois, jour
            ");
            $stmt->execute([$annee]);
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Mettre en cache
            $this->cache[$cache_key] = [
                'data' => $result,
                'timestamp' => time()
            ];
            
            return $result;
        } catch (PDOException $e) {
            throw new Exception("Erreur lors de la récupération des jours fériés : " . $e->getMessage());
        }
    }
    
    /**
     * Calcule les jours ouvrés entre deux dates avec des options avancées
     * @param string $date_debut Date de début (format Y-m-d)
     * @param string $date_fin Date de fin (format Y-m-d)
     * @param array $options Options de calcul supplémentaires
     * @return array Détails du calcul des jours
     */
    public function calculerJoursOuvres($date_debut, $date_fin, $options = []) {
        try {
            // Validation des dates
            $debut = new DateTime($date_debut);
            $fin = new DateTime($date_fin);
            
            if ($fin < $debut) {
                throw new Exception("La date de fin doit être postérieure à la date de début");
            }
            
            // Options par défaut
            $default_options = [
                'inclure_jours_feries' => false,
                'inclure_weekends' => false,
                'max_jours' => null,
                'jours_specifiques' => [],
                'exclure_jours' => []
            ];
            
            $options = array_merge($default_options, $options);
            
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($debut, $interval, $fin->modify('+1 day'));
            
            $jours_ouvres = 0;
            $jours_feries_comptes = 0;
            $weekends = 0;
            $liste_jours_feries = [];
            $liste_jours_exclus = [];
            
            // Récupérer les jours fériés pour l'année en cours
            $annee = $debut->format('Y');
            $jours_feries = $this->getJoursFeries($annee);
            
            foreach ($period as $date) {
                $jour_semaine = $date->format('N');
                $jour = $date->format('j');
                $mois = $date->format('n');
                $date_str = $date->format('Y-m-d');
                
                // Vérifier si la date est dans les jours exclus
                if (in_array($date_str, $options['exclure_jours'])) {
                    $liste_jours_exclus[] = [
                        'date' => $date_str,
                        'raison' => 'Jour exclu'
                    ];
                    continue;
                }
                
                // Vérifier si c'est un weekend
                if ($jour_semaine >= 6) {
                    $weekends++;
                    if ($options['inclure_weekends']) {
                        $jours_ouvres++;
                    }
                    continue;
                }
                
                // Vérifier si c'est un jour férié
                $est_jour_ferie = false;
                $jour_ferie_info = null;
                
                foreach ($jours_feries as $jour_ferie) {
                    if ($jour_ferie['est_recurrent']) {
                        if ($jour == $jour_ferie['jour'] && $mois == $jour_ferie['mois']) {
                            $est_jour_ferie = true;
                            $jour_ferie_info = $jour_ferie;
                            break;
                        }
                    } else {
                        if ($jour == $jour_ferie['jour'] && $mois == $jour_ferie['mois'] && $annee == $jour_ferie['annee']) {
                            $est_jour_ferie = true;
                            $jour_ferie_info = $jour_ferie;
                            break;
                        }
                    }
                }
                
                if ($est_jour_ferie) {
                    $jours_feries_comptes++;
                    $liste_jours_feries[] = [
                        'date' => $date_str,
                        'nom' => $jour_ferie_info['nom_jour_ferie'],
                        'type' => $jour_ferie_info['type_jour_ferie']
                    ];
                    if ($options['inclure_jours_feries']) {
                        $jours_ouvres++;
                    }
                    continue;
                }
                
                // Vérifier si c'est un jour spécifique à inclure
                if (in_array($date_str, $options['jours_specifiques'])) {
                    $jours_ouvres++;
                    continue;
                }
                
                // Jour ouvré normal
                $jours_ouvres++;
            }
            
            // Vérifier la limite maximale de jours
            if ($options['max_jours'] !== null && $jours_ouvres > $options['max_jours']) {
                $jours_ouvres = $options['max_jours'];
            }
            
            return [
                'jours_ouvres' => $jours_ouvres,
                'jours_feries' => $jours_feries_comptes,
                'weekends' => $weekends,
                'total' => $jours_ouvres + ($options['inclure_jours_feries'] ? $jours_feries_comptes : 0),
                'liste_jours_feries' => $liste_jours_feries,
                'liste_jours_exclus' => $liste_jours_exclus,
                'date_debut' => $date_debut,
                'date_fin' => $date_fin,
                'options_utilisees' => $options
            ];
            
        } catch (Exception $e) {
            throw new Exception("Erreur lors du calcul des jours ouvrés : " . $e->getMessage());
        }
    }
    
    /**
     * Vérifie si une date est un jour férié avec mise en cache
     * @param string $date Date à vérifier (format Y-m-d)
     * @return bool|array False si ce n'est pas un jour férié, sinon les informations du jour férié
     */
    public function estJourFerie($date) {
        $cache_key = "jour_ferie_{$date}";
        
        if (isset($this->cache[$cache_key]) && 
            (time() - $this->cache[$cache_key]['timestamp']) < $this->cache_duration) {
            return $this->cache[$cache_key]['data'];
        }
        
        try {
            $date_obj = new DateTime($date);
            $jour = $date_obj->format('j');
            $mois = $date_obj->format('n');
            $annee = $date_obj->format('Y');
            
            $stmt = $this->pdo->prepare("
                SELECT * FROM system_jour_ferie 
                WHERE (est_recurrent = 1 AND jour = ? AND mois = ?) 
                OR (annee = ? AND jour = ? AND mois = ?)
            ");
            $stmt->execute([$jour, $mois, $annee, $jour, $mois]);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Mettre en cache
            $this->cache[$cache_key] = [
                'data' => $result ? $result : false,
                'timestamp' => time()
            ];
            
            return $result ? $result : false;
            
        } catch (PDOException $e) {
            throw new Exception("Erreur lors de la vérification du jour férié : " . $e->getMessage());
        }
    }
    
    /**
     * Vérifie si une date est un weekend
     * @param string $date Date à vérifier (format Y-m-d)
     * @return bool True si c'est un weekend
     */
    public function estWeekend($date) {
        try {
            $date_obj = new DateTime($date);
            $jour_semaine = $date_obj->format('N');
            return $jour_semaine >= 6;
        } catch (Exception $e) {
            throw new Exception("Erreur lors de la vérification du weekend : " . $e->getMessage());
        }
    }
    
    /**
     * Vérifie si une date est un jour ouvré
     * @param string $date Date à vérifier (format Y-m-d)
     * @return bool True si c'est un jour ouvré
     */
    public function estJourOuvre($date) {
        try {
            return !$this->estWeekend($date) && !$this->estJourFerie($date);
        } catch (Exception $e) {
            throw new Exception("Erreur lors de la vérification du jour ouvré : " . $e->getMessage());
        }
    }
    
    /**
     * Calcule le prochain jour ouvré à partir d'une date donnée
     * @param string $date Date de départ (format Y-m-d)
     * @param int $max_jours Nombre maximum de jours à vérifier
     * @return string Date du prochain jour ouvré
     */
    public function getProchainJourOuvre($date, $max_jours = 30) {
        try {
            $date_obj = new DateTime($date);
            $jours_verifies = 0;
            
            do {
                $date_obj->modify('+1 day');
                $jours_verifies++;
                
                if ($jours_verifies > $max_jours) {
                    throw new Exception("Aucun jour ouvré trouvé dans les {$max_jours} prochains jours");
                }
            } while (!$this->estJourOuvre($date_obj->format('Y-m-d')));
            
            return $date_obj->format('Y-m-d');
        } catch (Exception $e) {
            throw new Exception("Erreur lors du calcul du prochain jour ouvré : " . $e->getMessage());
        }
    }
    
    /**
     * Calcule le jour ouvré précédent à partir d'une date donnée
     * @param string $date Date de départ (format Y-m-d)
     * @param int $max_jours Nombre maximum de jours à vérifier
     * @return string Date du jour ouvré précédent
     */
    public function getJourOuvrePrecedent($date, $max_jours = 30) {
        try {
            $date_obj = new DateTime($date);
            $jours_verifies = 0;
            
            do {
                $date_obj->modify('-1 day');
                $jours_verifies++;
                
                if ($jours_verifies > $max_jours) {
                    throw new Exception("Aucun jour ouvré trouvé dans les {$max_jours} jours précédents");
                }
            } while (!$this->estJourOuvre($date_obj->format('Y-m-d')));
            
            return $date_obj->format('Y-m-d');
        } catch (Exception $e) {
            throw new Exception("Erreur lors du calcul du jour ouvré précédent : " . $e->getMessage());
        }
    }
    
    /**
     * Vérifie si une période contient des jours fériés
     * @param string $date_debut Date de début (format Y-m-d)
     * @param string $date_fin Date de fin (format Y-m-d)
     * @return array Liste des jours fériés dans la période
     */
    public function getJoursFeriesDansPeriode($date_debut, $date_fin) {
        try {
            $debut = new DateTime($date_debut);
            $fin = new DateTime($date_fin);
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($debut, $interval, $fin->modify('+1 day'));
            
            $jours_feries = [];
            
            foreach ($period as $date) {
                $jour_ferie = $this->estJourFerie($date->format('Y-m-d'));
                if ($jour_ferie) {
                    $jours_feries[] = [
                        'date' => $date->format('Y-m-d'),
                        'nom' => $jour_ferie['nom_jour_ferie'],
                        'type' => $jour_ferie['type_jour_ferie']
                    ];
                }
            }
            
            return $jours_feries;
        } catch (Exception $e) {
            throw new Exception("Erreur lors de la vérification des jours fériés : " . $e->getMessage());
        }
    }
    
    /**
     * Nettoie le cache
     * @param string|null $key Clé spécifique à nettoyer, ou null pour tout nettoyer
     */
    public function clearCache($key = null) {
        if ($key !== null) {
            unset($this->cache[$key]);
        } else {
            $this->cache = [];
        }
    }
}

// Si le fichier est appelé directement via AJAX
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        $calculJoursOuvres = new CalculJoursOuvres($pdo);
        
        switch ($_POST['action']) {
            case 'calculer':
                if (!isset($_POST['date_debut']) || !isset($_POST['date_fin'])) {
                    throw new Exception("Dates manquantes");
                }
                
                $options = [
                    'inclure_jours_feries' => isset($_POST['inclure_jours_feries']) ? (bool)$_POST['inclure_jours_feries'] : false,
                    'inclure_weekends' => isset($_POST['inclure_weekends']) ? (bool)$_POST['inclure_weekends'] : false,
                    'max_jours' => isset($_POST['max_jours']) ? (int)$_POST['max_jours'] : null,
                    'jours_specifiques' => isset($_POST['jours_specifiques']) ? $_POST['jours_specifiques'] : [],
                    'exclure_jours' => isset($_POST['exclure_jours']) ? $_POST['exclure_jours'] : []
                ];
                
                $resultat = $calculJoursOuvres->calculerJoursOuvres(
                    $_POST['date_debut'],
                    $_POST['date_fin'],
                    $options
                );
                echo json_encode($resultat);
                break;
                
            case 'verifier_date':
                if (!isset($_POST['date'])) {
                    throw new Exception("Date manquante");
                }
                $date = $_POST['date'];
                $resultat = [
                    'est_jour_ouvre' => $calculJoursOuvres->estJourOuvre($date),
                    'est_weekend' => $calculJoursOuvres->estWeekend($date),
                    'jour_ferie' => $calculJoursOuvres->estJourFerie($date)
                ];
                echo json_encode($resultat);
                break;
                
            case 'jours_feries_periode':
                if (!isset($_POST['date_debut']) || !isset($_POST['date_fin'])) {
                    throw new Exception("Dates manquantes");
                }
                $resultat = $calculJoursOuvres->getJoursFeriesDansPeriode(
                    $_POST['date_debut'],
                    $_POST['date_fin']
                );
                echo json_encode($resultat);
                break;
                
            default:
                throw new Exception("Action non reconnue");
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?> 