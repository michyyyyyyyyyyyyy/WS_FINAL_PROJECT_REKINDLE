import React, { useState } from 'react';
import './AddItemPage.css';

const AddItemPage = () => {
  const [formData, setFormData] = useState({
    title: '',
    description: '',
    category: '',
    condition: '',
    availability: 'community',
    image: null,
  });
  const [errors, setErrors] = useState({});

  const validate = () => {
    const newErrors = {};
    if (!formData.title) newErrors.title = 'Item title is required.';
    if (!formData.description) newErrors.description = 'Description is required.';
    if (!formData.category) newErrors.category = 'Please select a category.';
    if (!formData.condition) newErrors.condition = 'Please select the item condition.';
    // A check for the image can also be added, e.g., if (!formData.image) ...
    return newErrors;
  };

  const handleChange = (e) => {
    const { id, value, type, name } = e.target;
    if (type === 'radio') {
      setFormData({ ...formData, [name]: value });
    } else {
      setFormData({ ...formData, [id]: value });
    }
  };

  const handleFileChange = (e) => {
    setFormData({ ...formData, image: e.target.files[0] });
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    const validationErrors = validate();
    setErrors(validationErrors);

    if (Object.keys(validationErrors).length === 0) {
      console.log('Form is valid, submitting item...', formData);
      // This is where we will later add the fetch() call to the backend
    }
  };

  return (
    <div className="add-item-page">
      <div className="container">
        <header className="add-item-header">
          <h1>Share a New Item</h1>
          <p>Fill out the details below to list your item on REKINDLE.</p>
        </header>

        <form className="add-item-form" onSubmit={handleSubmit} noValidate>
          <div className="form-section">
            <div className="input-group">
              <label htmlFor="title">Item Title</label>
              <input 
                type="text" 
                id="title" 
                placeholder="e.g., Classic Acoustic Guitar" 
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
                rows="6" 
                placeholder="Describe the item, its condition, and any other relevant details." 
                value={formData.description}
                onChange={handleChange}
                className={errors.description ? 'is-invalid' : ''}
              ></textarea>
              {errors.description && <p className="error-message">{errors.description}</p>}
            </div>
          </div>

          <div className="form-section">
            <div className="input-group">
              <label htmlFor="category">Category</label>
              <select 
                id="category" 
                value={formData.category}
                onChange={handleChange}
                className={errors.category ? 'is-invalid' : ''}
              >
                <option value="" disabled>Select a category</option>
                <option value="Books">Books</option>
                <option value="School Supplies">School Supplies</option>
                <option value="Clothes">Clothes</option>
                <option value="Bags">Bags</option>
                <option value="Electronics">Electronics</option>
                <option value="Other">Other</option>
              </select>
              {errors.category && <p className="error-message">{errors.category}</p>}
            </div>

            <div className="input-group">
              <label htmlFor="condition">Condition</label>
              <select 
                id="condition" 
                value={formData.condition}
                onChange={handleChange}
                className={errors.condition ? 'is-invalid' : ''}
              >
                <option value="" disabled>Select the item's condition</option>
                <option value="New">New</option>
                <option value="Used - Like New">Used - Like New</option>
                <option value="Used - Very Good">Used - Very Good</option>
                <option value="Used - Good">Used - Good</option>
                <option value="Used - Acceptable">Used - Acceptable</option>
              </select>
              {errors.condition && <p className="error-message">{errors.condition}</p>}
            </div>
          </div>

          <div className="form-section">
            <div className="input-group">
              <label>Item Availability</label>
              <div className="radio-group">
                <label>
                  <input type="radio" name="availability" value="community" checked={formData.availability === 'community'} onChange={handleChange} />
                  Community (Everyone)
                </label>
                <label>
                  <input type="radio" name="availability" value="hcdc" checked={formData.availability === 'hcdc'} onChange={handleChange} />
                  HCDC Students Only
                </label>
              </div>
            </div>

            <div className="input-group">
              <label htmlFor="image">Upload Image</label>
              <input type="file" id="image" accept="image/*" onChange={handleFileChange} />
            </div>
          </div>

          <div className="form-actions">
            <button type="submit" className="btn btn-primary">Submit Item</button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default AddItemPage;