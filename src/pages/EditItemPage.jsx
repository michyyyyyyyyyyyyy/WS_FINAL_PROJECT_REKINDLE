import React, { useState, useEffect } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { apiRequest, normalizeItem, toFormData } from '../api';
import { useAuth } from '../context/AuthContext';
import { ItemFormSkeleton } from '../components/Skeletons';
import './AddItemPage.css';

const EditItemPage = () => {
  const { itemId } = useParams();
  const navigate = useNavigate();
  const { user, loading: authLoading } = useAuth();
  
  const [item, setItem] = useState(null);
  const [formData, setFormData] = useState({
    title: '',
    description: '',
    category: 'Books',
    condition: 'Like New',
    visibility: 'community',
    image: null,
  });
  const [errors, setErrors] = useState({});
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState('');
  const [loadError, setLoadError] = useState('');

  useEffect(() => {
    let active = true;
    if (authLoading) {
      return () => { active = false; };
    }
    if (!user) {
      navigate('/login', { replace: true });
      return () => { active = false; };
    }

    apiRequest(`/api/items/details.php?id=${encodeURIComponent(itemId)}`)
      .then(({ item: foundItem }) => {
        if (!active) return;
        const loadedItem = normalizeItem(foundItem);
        setItem(loadedItem);
        setFormData({
          title: loadedItem.title,
          description: loadedItem.description,
          category: loadedItem.category,
          condition: loadedItem.condition,
          visibility: loadedItem.visibility_code,
          image: null,
        });
      })
      .catch((err) => {
        if (active) setLoadError(err.message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => { active = false; };
  }, [itemId, navigate, authLoading, user?.id]);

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

  const handleSubmit = async (e) => {
    e.preventDefault();
    const validationErrors = validate();
    setSubmitError('');
    if (Object.keys(validationErrors).length > 0) {
      setErrors(validationErrors);
      return;
    }
    setSubmitting(true);
    try {
      await apiRequest('/api/items/update.php', {
        method: 'POST',
        body: toFormData({
          id: item.id,
          title: formData.title,
          description: formData.description,
          category: formData.category,
          condition: formData.condition,
          visibility: formData.visibility,
          photo: formData.image,
        }),
      });
      navigate(`/item/${item.id}`);
    } catch (err) {
      setSubmitError(err.message);
      setErrors(err.errors || {});
    } finally {
      setSubmitting(false);
    }
  };

  if (authLoading || !user) {
    return <div className="add-item-page"><p role="status">Checking your account...</p></div>;
  }
  if (loading) {
    return <div className="add-item-page"><div className="container"><ItemFormSkeleton /></div></div>;
  }
  if (!item) {
    return (
      <div className="add-item-page">
        <p role="alert">{loadError || 'Unable to load this item.'}</p>
        <Link to="/items">Back to items</Link>
      </div>
    );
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
              <option>Clothing</option>
              <option>Bags</option>
              <option>Household Items</option>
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
              <option>Like New</option>
              <option>Good</option>
              <option>Fair</option>
            </select>
          </div>

          <div className="input-group">
            <label htmlFor="visibility">Who can see this item?</label>
            <select id="visibility" value={formData.visibility} onChange={handleChange}>
              <option value="community">Community (Everyone)</option>
              <option value="hcdc_students">HCDC Students Only</option>
            </select>
          </div>

          <div className="input-group">
            <label htmlFor="image">Replace image (optional)</label>
            <input type="file" id="image" accept="image/jpeg,image/png,image/gif,image/webp"
              onChange={(e) => setFormData({ ...formData, image: e.target.files[0] || null })} />
            {errors.photo && <p className="error-message">{errors.photo}</p>}
          </div>

          <div className="form-actions">
            <button type="button" className="btn btn-secondary" onClick={() => navigate(`/item/${item.id}`)}>
              Cancel
            </button>
            {submitError && <p className="error-message" role="alert">{submitError}</p>}
            <button type="submit" className="btn btn-primary" disabled={submitting}>
              {submitting ? 'Saving...' : 'Save Changes'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default EditItemPage;