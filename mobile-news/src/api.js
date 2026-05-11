export const API_CONFIG = {
  baseUrl: "https://jsonplaceholder.typicode.com",
  endpoints: {
    posts: "/posts",
    categories: "/users",
  },
};

export async function getPosts(page = 1, limit = 10) {
  const response = await fetch(`${API_CONFIG.baseUrl}${API_CONFIG.endpoints.posts}?_page=${page}&_limit=${limit}`);
  return response.json();
}

export async function getCategories() {
  const response = await fetch(`${API_CONFIG.baseUrl}${API_CONFIG.endpoints.categories}`);
  return response.json();
}

export async function getPost(slug) {
  const response = await fetch(`${API_CONFIG.baseUrl}${API_CONFIG.endpoints.posts}/${slug}`);
  return response.json();
}
