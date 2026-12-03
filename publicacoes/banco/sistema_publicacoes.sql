-- 1. Cria e seleciona o banco de dados
CREATE DATABASE IF NOT EXISTS sistema_publicacoes
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE sistema_publicacoes;

-- 2. Tabela Classificação (Independente)
CREATE TABLE IF NOT EXISTS classificacao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 3. Tabela Autores (Depende de Classificação)
CREATE TABLE IF NOT EXISTS autores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL,
    id_classificacao INT NOT NULL,
    CONSTRAINT fk_autor_classificacao
        FOREIGN KEY (id_classificacao)
        REFERENCES classificacao(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. Tabela Tipo de Publicação (Independente)
CREATE TABLE IF NOT EXISTS tipo_publicacao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 5. Tabela Convidados (Independente)
CREATE TABLE IF NOT EXISTS convidados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL,
    tipo VARCHAR(100) NOT NULL,
    instituicao VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

-- 6. Tabela Divulgação (Depende de Convidados)
CREATE TABLE IF NOT EXISTS divulgacao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    data_evento DATE NOT NULL,
    local_evento VARCHAR(150) NOT NULL,
    detalhes TEXT,
    id_convidados INT NOT NULL,
    CONSTRAINT fk_divulgacao_convidados
        FOREIGN KEY (id_convidados)
        REFERENCES convidados(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. Tabela Publicação (Depende de Divulgação, Autores e Tipo de Publicação)
CREATE TABLE IF NOT EXISTS publicacao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    ano INT NOT NULL,
    id_divulgacao INT NOT NULL,
    id_autores INT NOT NULL,
    id_tipo_publicacao INT NOT NULL,
    CONSTRAINT fk_publicacao_divulgacao
        FOREIGN KEY (id_divulgacao)
        REFERENCES divulgacao(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_publicacao_autores
        FOREIGN KEY (id_autores)
        REFERENCES autores(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_publicacao_tipo
        FOREIGN KEY (id_tipo_publicacao)
        REFERENCES tipo_publicacao(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. Dados iniciais para Tipo de Publicação
INSERT INTO tipo_publicacao (descricao) VALUES
('Livro'),
('Artigo Científico'),
('E-book'),
('Revista'),
('Monografia / TCC');