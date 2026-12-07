import React, { useEffect, useState } from 'react';
import { apiRequest, normalizeItem } from '../api';
import ItemCard from '../components/ItemCard';
import { ItemGridSkeleton } from '../components/Skeletons';
import { dummyItems } from '../dummy-data';
import './ItemBrowsingPage.css';

const categories = ["All", "Books", "School Supplies", "Clothing", "Bags", "Household Items", "Electronics", "Other"];

const ItemBrowsingPage = () => {
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedCategory, setSelectedCategory] = useState('All');
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [fallbackNotice, setFallbackNotice] = useState('');

  useEffect(() => {
    let active = true;
    const query = new URLSearchParams();
    if (selectedCategory !== 'All') query.set('category', selectedCategory);
    if (searchTerm.trim()) query.set('q', searchTerm.trim());

    setLoading(true);
    setError('');
    setFallbackNotice('');
    apiRequest(`/api/items/list.php${query.size ? `?${query}` : ''}`)
      .then(({ items: listedItems }) => {
        if (active) setItems(listedItems.map(normalizeItem));
      })
      .catch((err) => {
        if (!active) return;
        if (err.status && err.status < 500) {
          setError(err.message);
          return;
        }

        const search = searchTerm.trim().toLowerCase();
        const fallbackItems = dummyItems
          .map((item) => ({
            ...item,
            id: `sample-${item.id}`,
            category: item.category === 'Clothes' ? 'Clothing' : item.category,
            availability: 'Available',
            is_dummy: true,
          }))
          .filter((item) => (
            (selectedCategory === 'All' || item.category === selectedCategory)
            && (!search || `${item.title} ${item.description}`.toLowerCase().includes(search))
          ));

        setItems(fallbackItems);
        setFallbackNotice(`Live items are unavailable (${err.message}). Showing sample items.`);
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => { active = false; };
  }, [searchTerm, selectedCategory]);

  return (
    <div className="item-browsing-page">
      <div className="container">
        <header className="browsing-header">
          <h1>Explore the Community's Collection</h1>
          <p>Find pre-loved items shared by students and community members.</p>
        </header>

        <div className="filter-controls">
          <div className="search-bar">
            <input
              type="text"
              placeholder="Search for items..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
            />
          </div>
          <div className="category-filters">
            {categories.map(category => (
              <button
                key={category}
                className={`category-btn ${selectedCategory === category ? 'active' : ''}`}
                onClick={() => setSelectedCategory(category)}
              >
                {category}
              </button>
            ))}
          </div>
        </div>

        {loading ? (
          <ItemGridSkeleton />
        ) : error ? (
          <p className="status-message" role="alert">{error}</p>
        ) : (
          <>
            {fallbackNotice && <p className="status-message" role="status">{fallbackNotice}</p>}
            {items.length > 0 ? (
              <div className="items-grid">
                {items.map(item => (
                  <ItemCard key={item.id} item={item} />
                ))}
              </div>
            ) : (
              <p className="status-message">No items match your current filters. Try a different search!</p>
            )}
          </>
        )}
      </div>
    </div>
  );
};

export default ItemBrowsingPage;