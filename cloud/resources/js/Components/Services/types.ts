import type { Removal } from '@/types';

export interface Offer { id: number; name: string; category: string; minutes: number; priceZl: number; price: string; active: boolean; canEdit: boolean; removal: Removal | null }
export interface CatalogueEntry { id: number; name: string; category: string; archived: boolean; removal: Removal | null }
export interface CategoryRow { id: number; name: string; services: number; removal: Removal }
export interface CatalogueOption { id: number; name: string; category: string }
