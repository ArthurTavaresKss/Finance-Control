-- Migration 0004: a exclusão de conta passou a ser definitiva, como a tela
-- sempre prometeu. Contas "excluídas" na versão antiga ficavam só desativadas
-- (ativo = 0), com todos os dados guardados. Esta migration apaga essas contas
-- e, pelas chaves estrangeiras em cascata, os lançamentos delas.
-- O auto-deploy faz backup do banco antes de aplicar migrations.

DELETE FROM `usuarios` WHERE `ativo` = 0;
