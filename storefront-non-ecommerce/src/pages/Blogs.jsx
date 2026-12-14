import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { getBlogPosts, getBlogCategories } from '../services/api';
import { Search, Loader2, Calendar, Folder, BookOpen } from 'lucide-react';

const Blogs = () => {
  const [posts, setPosts] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [selectedCategory, setSelectedCategory] = useState('');
  const [searchTerm, setSearchTerm] = useState('');

  useEffect(() => {
    async function loadData() {
      try {
        setLoading(true);
        const [postsRes, catRes] = await Promise.allSettled([
          getBlogPosts({ category: selectedCategory, search: searchTerm }),
          getBlogCategories()
        ]);

        if (postsRes.status === 'fulfilled' && postsRes.value) {
          const rawList = Array.isArray(postsRes.value) ? postsRes.value : (postsRes.value.posts || []);
          setPosts(rawList);
        } else {
          setPosts([]);
        }

        if (catRes.status === 'fulfilled' && Array.isArray(catRes.value)) {
          setCategories(catRes.value);
        }
      } catch (err) {
        console.warn('[Blogs] Failed to fetch live posts:', err);
        setPosts([]);
      } finally {
        setLoading(false);
      }
    }
    loadData();
  }, [selectedCategory, searchTerm]);

  return (
    <div className="min-h-screen bg-gray-50 pb-16">
      {/* Page Heading */}
      <div className="bg-gradient-to-r from-blue-900 via-indigo-900 to-blue-800 text-white py-12 md:py-16">
        <div className="container mx-auto px-4 text-center">
          <h1 className="text-3xl md:text-5xl font-extrabold tracking-tight mb-3">Our Blogs & Articles</h1>
          <p className="text-blue-100 max-w-2xl mx-auto text-sm md:text-base">
            Stay updated with the latest news, exam preparation tips, study strategies, and educational insights.
          </p>

          {/* Search & Category Filter */}
          <div className="mt-8 max-w-2xl mx-auto flex flex-col sm:flex-row gap-3">
            <div className="relative flex-1">
              <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
              <input
                type="text"
                placeholder="Search articles..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white text-gray-800 outline-none text-sm shadow-md focus:ring-2 focus:ring-blue-400"
              />
            </div>
            {categories.length > 0 && (
              <select
                value={selectedCategory}
                onChange={(e) => setSelectedCategory(e.target.value)}
                className="px-4 py-2.5 rounded-xl bg-white text-gray-800 text-sm font-medium outline-none shadow-md"
              >
                <option value="">All Categories</option>
                {categories.map((cat) => (
                  <option key={cat.id || cat.slug} value={cat.slug || cat.name}>
                    {cat.name}
                  </option>
                ))}
              </select>
            )}
          </div>
        </div>
      </div>

      {/* Blog Grid or Coming Soon Empty State */}
      <div className="container mx-auto px-4 py-12">
        {loading ? (
          <div className="flex justify-center items-center py-20 text-blue-600">
            <Loader2 size={36} className="animate-spin" />
          </div>
        ) : posts.length === 0 ? (
          <div className="max-w-xl mx-auto text-center py-16 px-6 bg-white rounded-3xl shadow-lg border border-gray-100">
            <div className="w-20 h-20 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-5 shadow-inner">
              <BookOpen size={40} />
            </div>
            <h3 className="text-2xl font-bold text-gray-800 mb-2">Blogs Coming Soon</h3>
            <p className="text-gray-600 text-sm md:text-base leading-relaxed mb-6">
              We are currently preparing insightful articles, exam preparation tips, and study strategies for you. Please check back soon!
            </p>
            <Link
              to="/"
              className="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-2.5 rounded-full transition-all shadow-md"
            >
              Return to Homepage
            </Link>
          </div>
        ) : (
          <div className="max-w-7xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
            {posts.map((post) => {
              const postSlug = post.slug || post.id;
              const title = post.title || 'Untitled Post';
              const image = post.image_url || post.image || 'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=800';
              const category = post.category_name || post.category || 'Updates';
              const date = post.created_at || post.date || '';
              const excerpt = post.short_description || post.excerpt || '';

              return (
                <Link 
                  key={post.id || postSlug}
                  to={`/blog/${postSlug}`}
                  className="bg-white rounded-2xl shadow-md overflow-hidden hover:shadow-xl transition-all hover:-translate-y-1 flex flex-col group border border-gray-100"
                >
                  <div className="relative h-48 overflow-hidden bg-gray-100">
                    <img 
                      src={image} 
                      alt={title}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    />
                  </div>

                  <div className="p-6 flex-1 flex flex-col justify-between">
                    <div>
                      <div className="flex items-center gap-3 mb-3 text-xs">
                        <span className="bg-blue-50 text-blue-700 font-semibold px-3 py-1 rounded-full flex items-center gap-1">
                          <Folder size={12} />
                          {category}
                        </span>
                        {date && (
                          <span className="text-gray-400 flex items-center gap-1">
                            <Calendar size={12} />
                            {date}
                          </span>
                        )}
                      </div>

                      <h3 className="text-lg font-bold text-gray-900 mb-2 group-hover:text-blue-600 transition-colors line-clamp-2">
                        {title}
                      </h3>

                      <p className="text-gray-600 text-sm mb-4 leading-relaxed line-clamp-3">
                        {excerpt}
                      </p>
                    </div>

                    <span className="text-blue-600 text-sm font-semibold group-hover:text-blue-700 transition-colors inline-flex items-center gap-1">
                      Read Article →
                    </span>
                  </div>
                </Link>
              );
            })}
          </div>
        )}
      </div>
    </div>
  );
};

export default Blogs;
