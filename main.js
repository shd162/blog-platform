const postModal = document.getElementById('post-modal');
const createPostBtn = document.getElementById('create-post-btn');
const closeBtns = document.querySelectorAll('.close-btn, .close-modal, .close-comment');


document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded');
    initializeReactions();
    initializeModals();
    initializeComments();
    initializeImageUploads();
    initializeForms();
    initializeEditPosts();
});

function initializeReactions() {
    document.querySelectorAll('.like-btn, .dislike-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            if (!isLoggedIn()) return;
            
            const postId = this.dataset.postId;
            const reaction = this.classList.contains('like-btn') ? 'like' : 'dislike';
            
            try {
                const response = await fetch('reaction.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `post_id=${postId}&reaction=${reaction}`
                });
                
                if (response.ok) {
                    const data = await response.json();
                 
                    const postElement = this.closest('.post-card');
                    postElement.querySelector('.likes-count').textContent = data.likes;
                    postElement.querySelector('.dislikes-count').textContent = data.dislikes;
         
                    if (this.classList.contains('active')) {
                        this.classList.remove('active', 'like', 'dislike');
                    } else {
                        this.classList.add('active', reaction);
                        const oppositeBtn = this.classList.contains('like-btn') 
                            ? postElement.querySelector('.dislike-btn')
                            : postElement.querySelector('.like-btn');
                        oppositeBtn.classList.remove('active', 'like', 'dislike');
                    }
                }
            } catch (error) {
                console.error('Ошибка:', error);
            }
        });
    });
}


function initializeModals() {
    const postModal = document.getElementById('post-modal');
    const createPostBtn = document.getElementById('create-post-btn');
    const closeBtns = document.querySelectorAll('.close-btn, .close-modal, .close-comment');
    
    if (createPostBtn && postModal) {
        createPostBtn.addEventListener('click', () => {
            postModal.classList.add('open');
        });
    }
    
    closeBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.classList.remove('open');
            });
        });
    });
    

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('open');
            }
        });
    });
}


function initializeComments() {

    document.querySelectorAll('.add-comment-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const postId = btn.dataset.postId;
            const modal = document.getElementById(`comment-modal-${postId}`);
            if (modal) modal.classList.add('open');
        });
    });
    
    document.querySelectorAll('.toggle-comments').forEach(btn => {
        btn.addEventListener('click', () => {
            const postId = btn.dataset.postId;
            const container = document.getElementById(`comments-${postId}`);
            const arrow = btn.querySelector('span:first-child');
            
            if (container.classList.contains('open')) {
                container.classList.remove('open');
                arrow.textContent = '▼';
            } else {
                container.classList.add('open');
                arrow.textContent = '▲';
            }
        });
    });
}

function initializeImageUploads() {
    const imageUploadInputs = document.querySelectorAll('.image-upload-input');
    imageUploadInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const previewContainer = this.closest('.image-upload').querySelector('.image-preview-container');
            previewContainer.innerHTML = '';
            
            Array.from(e.target.files).forEach(file => {
                if (!file.type.match('image.*')) return;
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewItem = document.createElement('div');
                    previewItem.className = 'image-preview-item';
                    
                    const img = document.createElement('img');
                    img.className = 'preview-image';
                    img.src = e.target.result;
                    
                    const removeBtn = document.createElement('button');
                    removeBtn.className = 'remove-image';
                    removeBtn.innerHTML = '×';
                    removeBtn.addEventListener('click', () => {
                        previewItem.remove();
                        updateFileInput(input);
                    });
                    
                    previewItem.appendChild(img);
                    previewItem.appendChild(removeBtn);
                    previewContainer.appendChild(previewItem);
                }
                reader.readAsDataURL(file);
            });
        });
    });
}

function initializeForms() {
 
    const postForm = document.getElementById('create-post-form');
    if (postForm) {
        postForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Публикация...';
            
            fetch(this.action, {
                method: 'POST',
                body: new FormData(this)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const postModal = document.getElementById('post-modal');
                    if (postModal) postModal.classList.remove('open');
                    this.reset();
                    const previewContainer = this.querySelector('.image-preview-container');
                    if (previewContainer) previewContainer.innerHTML = '';
                    window.location.reload();
                } else {
                    alert(data.error || 'Ошибка при создании поста');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка при отправке формы');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
    }
    
    document.querySelectorAll('.comment-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Отправка...';
            
            fetch(this.action, {
                method: 'POST',
                body: new FormData(this)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.closest('.modal').classList.remove('open');
                    this.reset();
                    window.location.reload();
                } else {
                    alert(data.error || 'Ошибка при отправке комментария');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Ошибка при отправке комментария');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
    });
}

function updateFileInput(input) {
    const files = Array.from(input.files);
    const previewContainer = input.closest('.image-upload').querySelector('.image-preview-container');
    const dataTransfer = new DataTransfer();
    
    Array.from(previewContainer.children).forEach((previewItem, index) => {
        dataTransfer.items.add(files[index]);
    });
    
    input.files = dataTransfer.files;
}

function isLoggedIn() {
    return document.querySelector('.profile-icon') !== null;
}
const registerForm = document.querySelector('form[method="post"]');
if (registerForm && registerForm.querySelector('input[name="confirm_password"]')) {
    registerForm.addEventListener('submit', function(e) {
        const password = this.querySelector('input[name="password"]');
        const confirmPassword = this.querySelector('input[name="confirm_password"]');
        
        if (password.value !== confirmPassword.value) {
            e.preventDefault();
            alert('Пароль неверный');
            confirmPassword.focus();
            return false;
        }
        
        if (password.value.length < 6) {
            e.preventDefault();
            alert('Пароль должен быть длиннее 6 симболов!');
            password.focus();
            return false;
        }
    });
    
    const passwordInputs = registerForm.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            const password = registerForm.querySelector('input[name="password"]');
            const confirmPassword = registerForm.querySelector('input[name="confirm_password"]');
            
            if (confirmPassword.value && password.value !== confirmPassword.value) {
                confirmPassword.style.borderColor = '#dc3545';
            } else {
                confirmPassword.style.borderColor = '';
            }
        });
    });
    document.querySelectorAll('.show-more-comments-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const postId = this.dataset.postId;
        const hiddenComments = document.getElementById(`hidden-comments-${postId}`);
        const showMoreBtn = document.querySelector(`.show-more-comments-btn[data-post-id="${postId}"]`);
        const showLessBtn = document.querySelector(`.show-less-comments-btn[data-post-id="${postId}"]`);
        
        hiddenComments.style.display = 'block';
        showMoreBtn.style.display = 'none';
        showLessBtn.style.display = 'inline-block';
    });
});

document.querySelectorAll('.show-less-comments-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const postId = this.dataset.postId;
        const hiddenComments = document.getElementById(`hidden-comments-${postId}`);
        const showMoreBtn = document.querySelector(`.show-more-comments-btn[data-post-id="${postId}"]`);
        const showLessBtn = document.querySelector(`.show-less-comments-btn[data-post-id="${postId}"]`);
        
        hiddenComments.style.display = 'none';
        showMoreBtn.style.display = 'inline-block';
        showLessBtn.style.display = 'none';
    });
});
}
document.querySelectorAll('.show-more-comments-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const postId = this.dataset.postId;
        const hiddenComments = document.getElementById(`hidden-comments-${postId}`);
        const showMoreBtn = this;
        const showLessBtn = document.querySelector(`.show-less-comments-btn[data-post-id="${postId}"]`);
        
        hiddenComments.style.display = 'block';
        showMoreBtn.style.display = 'none';
        showLessBtn.style.display = 'inline-block';
    });
});


document.querySelectorAll('.show-less-comments-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const postId = this.dataset.postId;
        const hiddenComments = document.getElementById(`hidden-comments-${postId}`);
        const showMoreBtn = document.querySelector(`.show-more-comments-btn[data-post-id="${postId}"]`);
        const showLessBtn = this;
        
        hiddenComments.style.display = 'none';
        showMoreBtn.style.display = 'inline-block';
        showLessBtn.style.display = 'none';
    });
});

document.querySelectorAll('.view-comments-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const postId = this.dataset.postId;
        const modal = document.getElementById(`comments-modal-${postId}`);
        console.log('Opening comments modal for post:', postId, modal);
        if (modal) {
            modal.style.display = 'block';
        }
    });
});

document.querySelectorAll('.close-comments-modal').forEach(btn => {
    btn.addEventListener('click', function() {
        this.closest('.comments-modal').style.display = 'none';
    });
});

window.addEventListener('click', function(event) {
    document.querySelectorAll('.comments-modal').forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
});
function initializeEditPosts() {
    document.querySelectorAll('.edit-post-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const postId = this.dataset.postId;
            window.location.href = `edit_post.php?id=${postId}`;
        });
    });
}


