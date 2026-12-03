import React, { useState, useMemo } from 'react';
import { dummyItems } from '../dummy-data'; // Import from our new central file
import ItemCard from '../components/ItemCard';
import './ItemBrowsingPage.css';

const categories = ["All", "Books", "School Supplies", "Clothes", "Bags", "Electronics", "Other"];

const ItemBrowsingPage = () => {
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedCategory, setSelectedCategory] = useState('All');

  const filteredItems = useMemo(() => {
    return dummyItems.filter(item => {
      const matchesCategory = selectedCategory === 'All' || item.category === selectedCategory;
      const matchesSearch = (item.title || item.name || '').toLowerCase().includes(searchTerm.toLowerCase());
      return matchesCategory && matchesSearch;
    });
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

        {filteredItems.length > 0 ? (
          <div className="items-grid">
            {filteredItems.map(item => (
              <ItemCard key={item.id} item={item} />
            ))}
          </div>
        ) : (
          <p className="status-message">No items match your current filters. Try a different search!</p>
        )}
      </div>
    </div>
  );
};

export default ItemBrowsingPage;