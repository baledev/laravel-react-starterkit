import type { Can, NavItem } from '@/types';

/**
 * The sidebar links of resources, each shown to users with its permission.
 * `php artisan make:crud` adds to this list.
 */
export const resourceNavItems: (NavItem & { can: keyof Can })[] = [];
