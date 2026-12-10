export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /** Verdadero si el usuario tiene ficha profesional (ver CasoPolicy::viewAny). */
    puedeVerCasos: boolean;
    /** Verdadero para supervisores (ver CasoPolicy::verEquipo): pueden ver las métricas del piloto. */
    puedeVerMetricas: boolean;
    /** Cuenta de administración: ve Usuarios y Auditoría. */
    esAdministrador: boolean;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
