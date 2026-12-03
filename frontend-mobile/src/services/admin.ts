import type { AdminTitle, HomeSettings, TitleInput } from '@/types/admin';
import type { Genre, Kind, Page } from '@/types/catalog';
import { api } from './api';

const base = (kind: Kind) => (kind === 'movie' ? '/admin/movies' : '/admin/series');

type ListQuery = { search?: string; status?: string; page?: number; per_page?: number; include_archived?: number };

export const admin = {
  titles: (kind: Kind, query: ListQuery) => api<Page<AdminTitle>>(base(kind), { query }),
  title: async (kind: Kind, id: string) => (await api<{ data: AdminTitle }>(`${base(kind)}/${id}`)).data,
  saveTitle: async (kind: Kind, id: string | undefined, body: TitleInput) => (
    await api<{ data: AdminTitle }>(id ? `${base(kind)}/${id}` : base(kind), { method: id ? 'PUT' : 'POST', body })
  ).data,
  publish: (kind: Kind, id: number) => api(`${base(kind)}/${id}/publish`, { method: 'POST' }),
  unpublish: (kind: Kind, id: number) => api(`${base(kind)}/${id}/unpublish`, { method: 'POST' }),
  archive: (kind: Kind, id: number) => api(`${base(kind)}/${id}`, { method: 'DELETE' }),
  restore: (kind: Kind, id: number) => api(`${base(kind)}/${id}/restore`, { method: 'POST' }),

  genres: async () => (await api<Page<Genre>>('/admin/genres')).data,
  createGenre: async (name: string) => (await api<{ data: Genre }>('/admin/genres', { method: 'POST', body: { name } })).data,

  homeSettings: async () => (await api<{ data: HomeSettings }>('/admin/settings/home')).data,
  saveHomeSettings: (body: HomeSettings) => api('/admin/settings/home', { method: 'PUT', body }),
};
