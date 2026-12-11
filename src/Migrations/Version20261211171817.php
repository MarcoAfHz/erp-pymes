<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211171817 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE cliente (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(150) NOT NULL, nif VARCHAR(9) NOT NULL, email VARCHAR(180) DEFAULT NULL, telefono VARCHAR(20) DEFAULT NULL, direccion VARCHAR(200) DEFAULT NULL, ciudad VARCHAR(100) DEFAULT NULL, activo TINYINT NOT NULL, creado_en DATETIME NOT NULL, UNIQUE INDEX UNIQ_F41C9B25ADE62BBB (nif), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE movimiento_stock (id INT AUTO_INCREMENT NOT NULL, fecha DATETIME NOT NULL, tipo VARCHAR(20) NOT NULL, cantidad INT NOT NULL, stock_resultante INT NOT NULL, motivo VARCHAR(255) DEFAULT NULL, producto_id INT NOT NULL, usuario_id INT DEFAULT NULL, INDEX IDX_4AEEC2D01A8B7D9 (fecha), INDEX IDX_4AEEC2D07645698E (producto_id), INDEX IDX_4AEEC2D0DB38439E (usuario_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE producto (id INT AUTO_INCREMENT NOT NULL, sku VARCHAR(30) NOT NULL, nombre VARCHAR(150) NOT NULL, descripcion LONGTEXT DEFAULT NULL, precio_centimos INT NOT NULL, iva INT NOT NULL, stock INT NOT NULL, stock_minimo INT NOT NULL, activo TINYINT NOT NULL, UNIQUE INDEX UNIQ_A7BB0615F9038C4 (sku), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE usuario (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, nombre VARCHAR(120) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_2265B05DE7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE movimiento_stock ADD CONSTRAINT FK_4AEEC2D07645698E FOREIGN KEY (producto_id) REFERENCES producto (id)');
        $this->addSql('ALTER TABLE movimiento_stock ADD CONSTRAINT FK_4AEEC2D0DB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE movimiento_stock DROP FOREIGN KEY FK_4AEEC2D07645698E');
        $this->addSql('ALTER TABLE movimiento_stock DROP FOREIGN KEY FK_4AEEC2D0DB38439E');
        $this->addSql('DROP TABLE cliente');
        $this->addSql('DROP TABLE movimiento_stock');
        $this->addSql('DROP TABLE producto');
        $this->addSql('DROP TABLE usuario');
    }
}
