-- Index utilisés par les vérifications de tentatives de connexion.
-- Cet index accélère le compteur anti-abus par IP sans créer un second compteur.
CREATE INDEX IF NOT EXISTS idx_tentative_ip_date
    ON tentative_connexion(ip, date);
