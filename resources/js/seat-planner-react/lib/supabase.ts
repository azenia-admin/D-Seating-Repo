/**
 * This project persists floor plans through Laravel + MySQL (`venue_layouts`), not Supabase.
 * The original React app expected a Supabase client; we provide a chainable no-op so
 * `supabase.from(...)` never throws when env keys are missing.
 */

export const isSupabaseConfigured = false;

type Result = { data: unknown; error: null };

const resolved = <T>(data: T): Promise<Result> =>
    Promise.resolve({ data, error: null });

/** Minimal PostgREST-like chain that safely no-ops (await returns empty / null data). */
function createQueryBuilder(): {
    select: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    insert: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    upsert: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    update: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    delete: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    eq: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    neq: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    in: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    order: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    limit: (..._args: unknown[]) => ReturnType<typeof createQueryBuilder>;
    single: () => Promise<Result>;
    maybeSingle: () => Promise<Result>;
    then: typeof Promise.prototype.then;
} {
    const builder = {
        select: () => builder,
        insert: () => builder,
        upsert: () => builder,
        update: () => builder,
        delete: () => builder,
        eq: () => builder,
        neq: () => builder,
        in: () => builder,
        order: () => builder,
        limit: () => builder,
        single: () => resolved(null),
        maybeSingle: () => resolved(null),
        then: (
            onFulfilled?: ((value: Result) => unknown) | null,
            onRejected?: ((reason: unknown) => unknown) | null,
        ) => resolved([]).then(onFulfilled as never, onRejected),
    };
    return builder;
}

export const supabase = {
    from(_table: string) {
        return createQueryBuilder();
    },
};
