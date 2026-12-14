import { useState, useEffect } from 'react';
import { useParams, Link } from 'react-router-dom';
import { Calendar, Clock, User, ArrowLeft, Share2, Loader2 } from 'lucide-react';
import { getBlogPost } from '../services/api';
import { blogPosts as fallbackPosts } from '../data/blogData';

const BlogDetail = () => {
  const { id } = useParams();
  const [post, setPost] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    async function loadPost() {
      try {
        setLoading(true);
        const data = await getBlogPost(id);
        if (data && (data.title || data.id)) {
          setPost(data);
        } else {
          const fb = fallbackPosts.find(p => String(p.id) === String(id));
          setPost(fb || null);
        }
      } catch (err) {
        console.warn('[BlogDetail] Failed to load post from API:', err);
        const fb = fallbackPosts.find(p => String(p.id) === String(id));
        setPost(fb || null);
      } finally {
        setLoading(false);
      }
    }
    loadPost();
  }, [id]);

  if (loading) {
    return (
      <div className="min-h-screen bg-gray-50 flex items-center justify-center py-20 text-blue-600">
        <Loader2 size={40} className="animate-spin" />
      </div>
    );
  }

  if (!post) {
    return (
      <div className="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-6 text-center">
        <h2 className="text-2xl font-bold text-gray-800 mb-2">Article Not Found</h2>
        <p className="text-gray-600 mb-6">The article you are looking for may have been removed or moved.</p>
        <Link to="/blogs" className="bg-blue-600 text-white px-6 py-2.5 rounded-full font-semibold">
          Back to Blogs
        </Link>
      </div>
    );
  }

  const title = post.title || 'Untitled Post';
  const category = post.category_name || post.category || 'Article';
  const author = post.author_name || post.author || 'Admin';
  const date = post.created_at || post.date || '';
  const readTime = post.read_time || post.readTime || '5 min read';
  const image = post.image_url || post.image || 'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=800';
  const content = post.content || post.description || '<p>No content available.</p>';
  const tags = Array.isArray(post.tags) ? post.tags : (typeof post.tags === 'string' ? post.tags.split(',') : ['Education']);

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Back Button */}
      <div className="container mx-auto px-4 py-4">
        <Link 
          to="/blogs" 
          className="inline-flex items-center gap-2 text-blue-600 hover:text-blue-700 font-medium transition-colors"
        >
          <ArrowLeft size={20} />
          Back to Blogs
        </Link>
      </div>

      {/* Hero Section */}
      <div className="relative w-full h-[300px] md:h-[450px] bg-gradient-to-br from-blue-900 to-indigo-900 overflow-hidden">
        <img 
          src={image} 
          alt={title}
          className="w-full h-full object-cover opacity-40"
        />
        <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent"></div>
        
        <div className="absolute bottom-0 left-0 right-0 p-6 md:p-12">
          <div className="container mx-auto max-w-4xl">
            <span className="inline-block bg-blue-600 text-white text-xs md:text-sm font-semibold px-3.5 py-1 rounded-full mb-3 shadow">
              {category}
            </span>
            <h1 className="text-2xl md:text-4xl lg:text-5xl font-bold text-white mb-4 leading-tight">
              {title}
            </h1>
            <div className="flex flex-wrap items-center gap-4 md:gap-6 text-white/90 text-xs md:text-sm">
              <div className="flex items-center gap-1.5">
                <User size={16} />
                <span>{author}</span>
              </div>
              {date && (
                <div className="flex items-center gap-1.5">
                  <Calendar size={16} />
                  <span>{date}</span>
                </div>
              )}
              <div className="flex items-center gap-1.5">
                <Clock size={16} />
                <span>{readTime}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Main Content */}
      <div className="container mx-auto px-4 py-8 md:py-12">
        <div className="max-w-4xl mx-auto">
          <article className="bg-white rounded-2xl shadow-lg p-6 md:p-10 border border-gray-100">
            {/* Share Header */}
            <div className="flex items-center justify-between mb-8 pb-6 border-b border-gray-100">
              <p className="text-gray-600 text-sm font-medium">Share this article:</p>
              <div className="flex gap-2.5">
                <button 
                  onClick={() => window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(window.location.href)}`, '_blank')}
                  className="w-9 h-9 flex items-center justify-center rounded-full bg-blue-600 text-white hover:bg-blue-700 transition-colors shadow-sm"
                >
                  <svg className="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                </button>
                <button 
                  onClick={() => window.open(`https://twitter.com/intent/tweet?url=${encodeURIComponent(window.location.href)}&text=${encodeURIComponent(title)}`, '_blank')}
                  className="w-9 h-9 flex items-center justify-center rounded-full bg-sky-500 text-white hover:bg-sky-600 transition-colors shadow-sm"
                >
                  <svg className="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                </button>
                <button 
                  onClick={() => {
                    if (navigator.clipboard) {
                      navigator.clipboard.writeText(window.location.href);
                      alert('Article link copied to clipboard!');
                    }
                  }}
                  className="w-9 h-9 flex items-center justify-center rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors shadow-sm"
                >
                  <Share2 size={16} />
                </button>
              </div>
            </div>

            {/* Content Body */}
            <div 
              className="prose prose-lg max-w-none blog-content"
              dangerouslySetInnerHTML={{ __html: content }}
            />

            {/* Tags */}
            {tags.length > 0 && (
              <div className="mt-10 pt-6 border-t border-gray-100">
                <h3 className="text-sm font-bold text-gray-800 mb-3">Tags:</h3>
                <div className="flex flex-wrap gap-2">
                  {tags.map((tag, index) => (
                    <span 
                      key={index}
                      className="bg-gray-100 text-gray-700 text-xs font-semibold px-3 py-1.5 rounded-full hover:bg-blue-100 hover:text-blue-700 transition-colors"
                    >
                      #{typeof tag === 'string' ? tag.trim() : tag}
                    </span>
                  ))}
                </div>
              </div>
            )}
          </article>
        </div>
      </div>
    </div>
  );
};

export default BlogDetail;
