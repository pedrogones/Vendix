#!/usr/bin/env bash
# Aplica no servidor as entregas já mergeadas (migrations + seeds aditivos + cache).
# Rode após atualizar o código e instalar as versões do composer.lock.
#
# Uso (raiz do Vendix):
#   bash scripts/aplicar-entregas.sh
#   bash scripts/aplicar-entregas.sh --with-build
#   bash scripts/aplicar-entregas.sh --dry-run
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

WITH_BUILD=0
DRY_RUN=0
TENANCY=0
for arg in "$@"; do
  case "$arg" in
    --with-build) WITH_BUILD=1 ;;
    --dry-run) DRY_RUN=1 ;;
    --tenancy) TENANCY=1 ;;
    -h|--help)
      cat <<'EOF'
Uso: bash scripts/aplicar-entregas.sh [--tenancy] [--with-build] [--dry-run]

Passos atuais:
  1. Conferir a instalação e publicar os assets do Filament.
  2. php artisan migrate --force
  3. Aplicar permissões aditivas de vendas e estoque, caixa, pedidos do chat,
     entregas e Operador.
  4. php artisan optimize:clear
  5. (opcional --with-build) npm ci && npm run build

Com --tenancy, migrations e permissões são aplicadas à central e aos bancos
das lojas pelos comandos próprios do Motor Central Vendix.
EOF
      exit 0
      ;;
    *)
      echo "Argumento desconhecido: $arg" >&2
      exit 1
      ;;
  esac
done

if [[ ! -f artisan ]]; then
  echo "Rode na raiz do Vendix (artisan não encontrado)." >&2
  exit 1
fi

run() {
  echo "+ $*"
  if [[ "$DRY_RUN" -eq 0 ]]; then
    "$@"
  fi
}

echo "==> Entregas Vendix — pós-deploy"
echo "    raiz: $ROOT"
echo

MODE=standalone
if [[ "$TENANCY" -eq 1 ]]; then
  MODE=central
fi

run php artisan vendix:deployment-check "$MODE"
run php artisan filament:assets

if [[ "$TENANCY" -eq 1 ]]; then
  run php artisan vendix:central-migrate --force
  run php artisan vendix:migrate-stores --force
  run php artisan optimize:clear --except=cache
else
  run php artisan migrate --force
  for seeder in SalesStockPermissionsSeeder CashRegisterPermissionsSeeder ChatOrdersPermissionsSeeder DeliveryPermissionsSeeder OperatorPermissionsSeeder; do
    run php artisan db:seed "--class=$seeder" --force
  done
  run php artisan optimize:clear
fi

if [[ "$WITH_BUILD" -eq 1 ]]; then
  echo "==> Build do frontend (public/build)"
  run npm ci
  run npm run build
fi

if [[ "$TENANCY" -eq 1 ]]; then
  run php artisan queue:restart
fi

echo
if [[ "$DRY_RUN" -eq 0 ]]; then
  echo "OK. Checklist manual:"
else
  echo "Simulação concluída. Checklist após a atualização:"
fi
echo "  [ ] Admin tem return-sales"
echo "  [ ] Admin acessa tarifas e bairros de entrega"
echo "  [ ] Operador abre/fecha o caixa e atende pedidos do chat"
echo "  [ ] Venda confirmada → Devolver itens"
echo "  [ ] Venda confirmada → Trocar itens (mesmo valor / mais caro / mais barato)"
echo "  [ ] Comprovante lista devoluções e trocas"
echo
echo "Docs: docs/VALIDACAO-DEVOLUCAO.md | docs/VALIDACAO-TROCA.md | docs/VALIDACAO-PEDIDO-CHAT.md"
echo "Alias legado: scripts/aplicar-devolucao-parcial.sh → este script"
