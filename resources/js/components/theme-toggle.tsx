import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';

/** Botón para cambiar entre tema claro y oscuro; siempre visible en cabeceras y pantallas de acceso. */
export default function ThemeToggle({ className }: { className?: string }) {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const esOscuro = resolvedAppearance === 'dark';

    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            className={className}
            onClick={() => updateAppearance(esOscuro ? 'light' : 'dark')}
            aria-label={
                esOscuro ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'
            }
            title={esOscuro ? 'Tema claro' : 'Tema oscuro'}
        >
            {esOscuro ? <Sun /> : <Moon />}
        </Button>
    );
}
