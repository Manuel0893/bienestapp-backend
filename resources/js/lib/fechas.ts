/** Formatea una fecha ISO como "16 nov 2026, 14:30" en hora de Chile. */
export function formatearFecha(iso: string): string {
    return new Date(iso).toLocaleString('es-CL', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

/** Convierte una fecha ISO al formato "YYYY-MM-DDTHH:mm" (hora local) que usa `<input type="datetime-local">`. */
export function aInputLocal(iso: string): string {
    const fecha = new Date(iso);
    const dosDigitos = (n: number) => String(n).padStart(2, '0');

    return `${fecha.getFullYear()}-${dosDigitos(fecha.getMonth() + 1)}-${dosDigitos(fecha.getDate())}T${dosDigitos(fecha.getHours())}:${dosDigitos(fecha.getMinutes())}`;
}

/** Tiempo transcurrido desde una fecha ISO, en texto corto: "hace 5 min", "hace 3 h", "hace 2 d". */
export function hace(iso: string): string {
    const minutos = Math.max(
        0,
        Math.floor((Date.now() - new Date(iso).getTime()) / 60000),
    );

    if (minutos < 1) {
        return 'ahora';
    }

    if (minutos < 60) {
        return `hace ${minutos} min`;
    }

    if (minutos < 60 * 24) {
        return `hace ${Math.floor(minutos / 60)} h`;
    }

    return `hace ${Math.floor(minutos / (60 * 24))} d`;
}

/** Duración en minutos como texto corto: "45 min", "2 h 5 min", "3 d 4 h". `null` se muestra como "—". */
export function duracion(minutos: number | null): string {
    if (minutos === null) {
        return '—';
    }

    if (minutos < 60) {
        return `${minutos} min`;
    }

    if (minutos >= 60 * 24) {
        const dias = Math.floor(minutos / (60 * 24));
        const horas = Math.floor((minutos % (60 * 24)) / 60);

        return horas === 0 ? `${dias} d` : `${dias} d ${horas} h`;
    }

    const resto = minutos % 60;

    return resto === 0
        ? `${Math.floor(minutos / 60)} h`
        : `${Math.floor(minutos / 60)} h ${resto} min`;
}
