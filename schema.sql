-- Cotrijuc Logística — Schema MySQL
-- Execute: mysql -u root -p cotrijuc < schema.sql

CREATE DATABASE IF NOT EXISTS cotrijuc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cotrijuc;

CREATE TABLE IF NOT EXISTS motoristas (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nome       VARCHAR(100) NOT NULL,
  telefone   VARCHAR(20)  NOT NULL UNIQUE,
  cpf        VARCHAR(20)  NULL,
  cidade     VARCHAR(80)  NOT NULL,
  status     ENUM('online','offline') NOT NULL DEFAULT 'online',
  criado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS caminhoes (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  placa          VARCHAR(10)  NOT NULL UNIQUE,
  modelo         VARCHAR(80)  NOT NULL,
  tipo           VARCHAR(40)  NOT NULL,
  capacidade     DECIMAL(6,1) NOT NULL,
  volume         DECIMAL(6,1) NULL,
  motorista_id   INT NULL,
  empresa        VARCHAR(80)  NOT NULL DEFAULT 'Terceirizado',
  cidade         VARCHAR(80)  NOT NULL,
  distancia_km   INT          NOT NULL DEFAULT 0,
  status         ENUM('disponivel','em_rota','manutencao') NOT NULL DEFAULT 'disponivel',
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (motorista_id) REFERENCES motoristas(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cargas (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  codigo         VARCHAR(12)  NOT NULL UNIQUE,
  produto        VARCHAR(80)  NOT NULL,
  peso           DECIMAL(8,1) NOT NULL,
  quantidade     INT NULL,
  local_coleta   VARCHAR(150) NOT NULL,
  local_entrega  VARCHAR(150) NOT NULL,
  distancia_km   INT NULL,
  prazo          DATE NULL,
  prioridade     ENUM('Normal','Urgente') NOT NULL DEFAULT 'Normal',
  tipo_veiculo   VARCHAR(40)  NULL,
  status         ENUM('aguardando','em_rota','entregue','cancelada') NOT NULL DEFAULT 'aguardando',
  motorista_id   INT NULL,
  caminhao_id    INT NULL,
  aceito_em      DATETIME NULL,
  entregue_em    DATETIME NULL,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (motorista_id) REFERENCES motoristas(id) ON DELETE SET NULL,
  FOREIGN KEY (caminhao_id)  REFERENCES caminhoes(id)  ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notificacoes (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  carga_id       INT NOT NULL,
  motorista_id   INT NOT NULL,
  status         ENUM('enviada','aceita','expirada') NOT NULL DEFAULT 'enviada',
  enviado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  respondido_em  DATETIME NULL,
  UNIQUE KEY uq_carga_motorista (carga_id, motorista_id),
  FOREIGN KEY (carga_id)     REFERENCES cargas(id)     ON DELETE CASCADE,
  FOREIGN KEY (motorista_id) REFERENCES motoristas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS historico (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  tipo          VARCHAR(30) NOT NULL,
  descricao     TEXT NOT NULL,
  referencia_id INT NULL,
  criado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ── SEED DATA ────────────────────────────────────────────────────
INSERT IGNORE INTO motoristas (nome, telefone, cpf, cidade, status) VALUES
  ('João Silva',    '(55) 99841-2233', '111.111.111-11', 'Tupanciretã', 'online'),
  ('Carlos Mendes', '(55) 99712-5566', '222.222.222-22', 'Ijuí',        'online'),
  ('André Rocha',   '(55) 98833-7744', '333.333.333-33', 'Cruz Alta',   'offline'),
  ('Pedro Alves',   '(55) 99600-1122', '444.444.444-44', 'Tupanciretã', 'online'),
  ('Marcos Lima',   '(55) 99500-3344', '555.555.555-55', 'Carazinho',   'online'),
  ('Roberto Faria', '(55) 99400-5566', '666.666.666-66', 'Passo Fundo', 'offline');

INSERT IGNORE INTO caminhoes (placa, modelo, tipo, capacidade, motorista_id, empresa, cidade, distancia_km, status) VALUES
  ('IVT-3821','Volvo FH 500',     'Graneleiro', 30, 1, 'Cotrijuc',     'Tupanciretã', 0,   'disponivel'),
  ('QRS-9910','Scania R450',      'Carreta',    33, 2, 'Terceirizado', 'Ijuí',        98,  'em_rota'),
  ('MLK-4402','DAF XF',           'Truck',      16, 3, 'Terceirizado', 'Cruz Alta',   112, 'manutencao'),
  ('BRT-7731','Mercedes Actros',  'Graneleiro', 28, 4, 'Cotrijuc',     'Tupanciretã', 0,   'disponivel'),
  ('FGT-5503','Volvo FH 460',     'Bitrem',     45, 5, 'Terceirizado', 'Carazinho',   143, 'disponivel'),
  ('HJK-2211','Iveco Stralis',    'Refrigerado',18, 6, 'Terceirizado', 'Passo Fundo', 178, 'disponivel'),
  ('PLO-8899','Scania G450',      'Baú',        25, NULL,'Terceirizado','Santa Maria', 240, 'disponivel'),
  ('VNM-3344','Volvo FH 540',     'Carreta',    33, NULL,'Cotrijuc',   'Porto Alegre',390, 'disponivel');

INSERT IGNORE INTO cargas (codigo, produto, peso, quantidade, local_coleta, local_entrega, distancia_km, prazo, prioridade, tipo_veiculo, status, caminhao_id, motorista_id) VALUES
  ('CRG-0040','Arroz',30,1500,'Silo Central - Santa Maria',  'Porto Alegre',290,'2025-06-08','Normal','Carreta',    'entregue', 8,   NULL),
  ('CRG-0041','Soja', 28,1400,'Silo Central - Tupanciretã',  'Porto Alegre',385,'2025-06-12','Urgente','Graneleiro','aguardando',NULL,NULL),
  ('CRG-0042','Milho',22,1100,'Armazém Norte - Tupanciretã','Cruz Alta',   110,'2025-06-10','Normal','Graneleiro', 'em_rota',  1,   1),
  ('CRG-0043','Trigo',18, 900,'Silo Sul - Ijuí',             'Passo Fundo', 95,'2025-06-14','Normal','Graneleiro', 'aguardando',NULL,NULL);

INSERT IGNORE INTO historico (tipo, descricao, referencia_id) VALUES
  ('carga',     'Carga CRG-0042 aceita por João Silva', 3),
  ('carga',     'Carga CRG-0040 entregue com sucesso',  1),
  ('motorista', 'Pedro Alves cadastrado via app',        4);
