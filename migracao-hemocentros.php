-- =====================================================
-- VidaDoadora - ajustes para o login dos hemocentros
-- Rode no phpMyAdmin, na aba SQL, com o banco `vidadoadora` selecionado.
-- =====================================================

USE `vidadoadora`;

-- 1) Foto de perfil.
--    login.php e perfil.php usam tb_usuarios.foto_path, mas o script principal do banco
--    não cria essa coluna. Se o seu banco já tem a coluna, este comando dá o erro
--    "Duplicate column name 'foto_path'": é só ignorar.
ALTER TABLE `tb_usuarios`
    ADD COLUMN `foto_path` VARCHAR(255) NULL AFTER `cidade`;


-- 2) Aprovar um hemocentro (para testar o painel).
--    Ainda não existe tela de administrador, então a aprovação é feita aqui.
--    Troque o CNPJ (só números) pelo do hemocentro que você cadastrou.
--
-- UPDATE `tb_hemocentros`
--    SET `status` = 'aprovado', `aprovado_em` = NOW()
--  WHERE `cnpj` = '00000000000000';
--
-- Para rejeitar ou suspender (o motivo aparece no painel do hemocentro):
--
-- UPDATE `tb_hemocentros`
--    SET `status` = 'rejeitado', `motivo_status` = 'Documento ilegível. Envie outro.'
--  WHERE `cnpj` = '00000000000000';