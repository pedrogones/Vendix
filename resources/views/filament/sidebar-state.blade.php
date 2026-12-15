<script>
    (() => {
        // O Filament usa este valor como uma lista ao montar a navegação.
        try {
            const saved = localStorage.getItem('collapsedGroups');
            let groups;

            try {
                groups = JSON.parse(saved);
            } catch {
                // O valor pode ter sido gravado em um formato antigo ou inválido.
            }

            if (!Array.isArray(groups)) {
                localStorage.setItem('collapsedGroups', '[]');
            }
        } catch {
            // O navegador pode bloquear o armazenamento local.
        }
    })();
</script>
