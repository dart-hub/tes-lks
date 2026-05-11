export const API_CONFIG = {
  baseUrl: "https://jsonplaceholder.typicode.com",
  endpoints: {
    posts: "/posts",
    categories: "/users",
  },
};

export async function fetchPosts(page = 1, limit = 10) {
  const res = await fetch(`${API_CONFIG.baseUrl}${API_CONFIG.endpoints.posts}?_page=${page}&_limit=${limit}`);
  return res.json();
}

export async function fetchCategories() {
  const res = await fetch(`${API_CONFIG.baseUrl}${API_CONFIG.endpoints.categories}`);
  return res.json();
}

export async function fetchPostBySlug(slug) {
  const id = Number(slug);
  const res = await fetch(`${API_CONFIG.baseUrl}${API_CONFIG.endpoints.posts}/${id}`);
  return res.json();
}
