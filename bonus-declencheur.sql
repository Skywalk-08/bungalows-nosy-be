DROP TRIGGER IF EXISTS verifier_chevauchement_reservation;

CREATE TRIGGER verifier_chevauchement_reservation
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
AND EXISTS (
    SELECT 1
    FROM reservation
    WHERE id_bungalow = NEW.id_bungalow
      AND statut = 'CONFIRMEE'
      AND arrivee < NEW.depart
      AND depart > NEW.arrivee
)
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;