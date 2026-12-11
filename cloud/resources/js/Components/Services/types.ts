export interface Offer { id: number; name: string; category: string; minutes: number; priceZl: number; price: string; active: boolean; canEdit: boolean }
export interface CatalogueEntry { id: number; name: string; category: string; archived: boolean }
export interface CatalogueOption { id: number; name: string; category: string }
