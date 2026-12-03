import React, { useState, useEffect } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { dummyItems } from '../dummy-data';
import './AddItemPage.css'; // We can reuse the same styles!

const EditItemPage = () => {
  const { itemId } = useParams();
  const navigate = useNavigate();
  
  const [item, setItem] = useState(null);
  const [formData, setFormData] = useState({
    title: '',
    description: '',
    category: 'Books',
    condition: 'Used - Like New',
  });
  const [errors, setErrors] = useState({});

  // Find the item and set the initial form data when the component loads
  useEffect(() => {
    const itemToEdit = dummyItems.find(i => i.id === parseInt(itemId));
    if (itemToEdit) {
      setItem(itemToEdit);
      setFormData({
        title: itemToEdit.title,
        description: itemToEdit.description,
        category: itemToEdit.category,
        condition: itemToEdit.condition,
      });
    } else {
      // If item not found, maybe redirect to a 404 page or back to browsing
      navigate('/items'); 
    }
  }, [itemId, navigate]);

  const validate = () => {
    const newErrors = {};
    if (!formData.title) newErrors.title = 'Title is required.';
    if (!formData.description) newErrors.description = 'Description is required.';
    if (formData.description.length < 20) newErrors.description = 'Description must be at least 20 characters long.';
    return newErrors;
  };

  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.id]: e.target.value });
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    const validationErrors = validate();
    if (Object.keys(validationErrors).length > 0) {
      setErrors(validationErrors);
      return;
    }
    
    // In a real app, you'd send this data to a backend API
    console.log("Updated Item Data:", { id: item.id, ...formData });
    alert(`Item "${formData.title}" updated successfully!`);
    navigate(`/item/${item.id}`); // Redirect back to the item's detail page
  };

  // If the item data hasn't been loaded yet, show a loading message
  if (!item) {
    return <div className="add-item-page"><p>Loading item data...</p></div>;
  }

  return (
    <div className="add-item-page">
      <div className="add-item-container">
        <form className="add-item-form" onSubmit={handleSubmit} noValidate>
          <h2 className="form-title">Edit Your Item</h2>
          <p className="form-subtitle">Update the details for "{item.title}"</p>

          <div className="input-group">
            <label htmlFor="title">Item Title</label>
            <input 
              type="text" 
              id="title" 
              placeholder="e.g., Introduction to Algorithms, 3rd Edition" 
              value={formData.title}
              onChange={handleChange}
              className={errors.title ? 'is-invalid' : ''}
            />
            {errors.title && <p className="error-message">{errors.title}</p>}
          </div>

          <div className="input-group">
            <label htmlFor="description">Description</label>
            <textarea 
              id="description" 
              rows="5"
              placeholder="Describe the item, its condition, and any other relevant details."
              value={formData.description}
              onChange={handleChange}
              className={errors.description ? 'is-invalid' : ''}
            ></textarea>
            {errors.description && <p className="error-message">{errors.description}</p>}
          </div>

          <div className="input-group">
            <label htmlFor="category">Category</label>
            <select 
              id="category"
              value={formData.category}
              onChange={handleChange}
            >
              <option>Books</option>
              <option>School Supplies</option>
              <option>Clothes</option>
              <option>Bags</option>
              <option>Electronics</option>
              <option>Other</option>
            </select>
          </div>

          <div className="input-group">
            <label htmlFor="condition">Condition</label>
            <select 
              id="condition"
              value={formData.condition}
              onChange={handleChange}
            >
              <option>New</option>
              <option>Used - Like New</option>
              <option>Used - Good</option>
              <option>Used - Worn</option>
            </select>
          </div>

          <div className="form-actions">
            <button type="button" className="btn btn-secondary" onClick={() => navigate(`/item/${item.id}`)}>
              Cancel
            </button>
            <button type="submit" className="btn btn-primary">
              Save Changes
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default EditItemPage;