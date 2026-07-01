// Function to validate and extract video info from various social media platforms
function extractVideoInfo(url) {
    let videoInfo = {
        platform: null,
        embedUrl: null,
        originalUrl: url
    };

    // Clean the URL first - handle any URL shorteners or redirects
    url = url.replace(/^https?:\/\/(www\.)?(bit\.ly|t\.co|goo\.gl|tinyurl\.com|tiny\.cc)\/\w+/, '');

    // YouTube - Handle all formats including shorts, shared, and mobile links
    let youtubeRegex = /(?:youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/|v\/|attribution_link\?(?:.*&)?v=)|youtu\.be\/|youtube\.com\/clip\/)([\w-]{11})/i;
    let youtubeMatch = url.match(youtubeRegex);

    // Instagram - Handle all formats including shared links from stories and DMs
    let instagramRegex = /(?:instagram\.com\/(?:p|reel|reels|tv|stories)\/|instagram\.com\/(?:[^\/]+)\/(?:p|reel|reels|tv|stories)\/)([\w-]+)(?:\/|\?|$|\s)/i;
    let instagramMatch = url.match(instagramRegex);

    // TikTok - Handle all possible shared link formats
    const tiktokPatterns = [
        /tiktok\.com\/@[\w.-]+\/video\/(\d+)/i,
        /vm\.tiktok\.com\/([\w]+)/i,
        /vt\.tiktok\.com\/([\w]+)/i,
        /tiktok\.com\/t\/([\w]+)/i,
        /tiktok\.com\/v\/(\d+)/i,
        /tiktok\.com\/share\/v\/(\d+)/i,
        /snaptik\.app\/(?:.*?)(?:video|v)\/(\d+)/i,
        /[?&]video_id=(\d+)/i
    ];

    let tiktokMatch = null;
    for (let pattern of tiktokPatterns) {
        const match = url.match(pattern);
        if (match) {
            tiktokMatch = match;
            break;
        }
    }

    if (youtubeMatch) {
        videoInfo.platform = 'youtube';
        videoInfo.embedUrl = `<iframe width="100%" height="300" src="https://www.youtube.com/embed/${youtubeMatch[1]}" frameborder="0" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe>`;
    } else if (instagramMatch) {
        videoInfo.platform = 'instagram';
        videoInfo.embedUrl = `<iframe width="100%" height="300" src="https://www.instagram.com/p/${instagramMatch[1]}/embed" frameborder="0" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe>`;
    } else if (tiktokMatch) {
        videoInfo.platform = 'tiktok';
        videoInfo.embedUrl = `<blockquote class="tiktok-embed" cite="${url}" style="max-width:100%; min-width:100%;" data-video-id="${tiktokMatch[1]}"><iframe id="tiktok_${tiktokMatch[1]}" style="width:100%; height:300px;" src="https://www.tiktok.com/embed/v2/${tiktokMatch[1]}?autoplay=0"></iframe></blockquote><script async src="https://www.tiktok.com/embed.js"></script>`;
    }

    return videoInfo;
}

// Function to create video preview element
function createVideoPreview(videoInfo) {
    const previewDiv = document.createElement('div');
    previewDiv.className = 'videoPreviewItem';
    previewDiv.setAttribute('data-platform', videoInfo.platform);
    previewDiv.setAttribute('data-original-url', videoInfo.originalUrl);

    let embedElement;
    if (videoInfo.platform === 'tiktok') {
        // For TikTok, use blockquote with script
        embedElement = document.createElement('div');
        embedElement.innerHTML = videoInfo.embedUrl;
        embedElement = embedElement.firstChild;
        embedElement.style.maxWidth = '100%';
        embedElement.style.margin = '0 auto';

        // Create a loading placeholder
        const loadingDiv = document.createElement('div');
        loadingDiv.style.height = '300px';
        loadingDiv.style.display = 'flex';
        loadingDiv.style.alignItems = 'center';
        loadingDiv.style.justifyContent = 'center';
        loadingDiv.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
        embedElement.appendChild(loadingDiv);

        // Add TikTok embed script if not already present
        if (!document.querySelector('script[src*="tiktok.com/embed.js"]')) {
            const script = document.createElement('script');
            script.src = 'https://www.tiktok.com/embed.js';
            script.onload = () => {
                loadingDiv.remove();
            };
            document.body.appendChild(script);
        } else {
            setTimeout(() => loadingDiv.remove(), 1000);
        }
    } else {
        // For YouTube and Instagram, use iframe
        embedElement = document.createElement('div');
        embedElement.innerHTML = videoInfo.embedUrl;
        embedElement = embedElement.firstChild;
    }

    const deleteButton = document.createElement('button');
    deleteButton.className = 'btn btn-danger btn-sm videoDeleteButton';
    deleteButton.innerHTML = '×';
    deleteButton.onclick = function() {
        previewDiv.remove();
        document.querySelector('.initial-state').style.display = 'block';
        // Clear the hidden inputs
        document.getElementById('videoPlatform').value = '';
        document.getElementById('videoURL').value = '';
        document.getElementById('originalVideoURL').value = '';
    };

    // Add platform icon and original URL
    const linkInfo = document.createElement('div');
    linkInfo.className = 'videoLinkInfo';
    linkInfo.innerHTML = `<i class="fab fa-${videoInfo.platform}"></i> ${videoInfo.originalUrl}`;

    previewDiv.appendChild(embedElement);
    previewDiv.appendChild(deleteButton);
    previewDiv.appendChild(linkInfo);

    return previewDiv;
}

// Initialize video link handling
document.addEventListener('DOMContentLoaded', function() {
    const videoLinksInput = document.getElementById('videoLinksInput');
    const videoPreview = document.getElementById('videoPreview');
    const addVideoLinksBtn = document.getElementById('addVideoLinks');
    const originalVideoURL = document.getElementById('originalVideoURL');
    const collapseVideo = document.getElementById('collapseVideo');

    // Auto-load existing video if present
    if (originalVideoURL && originalVideoURL.value) {
        const videoInfo = extractVideoInfo(originalVideoURL.value);
        if (videoInfo.platform) {
            const previewElement = createVideoPreview(videoInfo);
            videoPreview.innerHTML = '';
            videoPreview.appendChild(previewElement);
            document.querySelector('.initial-state').style.display = 'none';
            
            // Expand the accordion
            if (collapseVideo) {
                collapseVideo.classList.add('show');
                // Add 'aria-expanded' attribute to the button
                const accordionButton = document.querySelector('[data-bs-target="#collapseVideo"]');
                if (accordionButton) {
                    accordionButton.setAttribute('aria-expanded', 'true');
                    accordionButton.classList.remove('collapsed');
                }
            }
        }
    }

    addVideoLinksBtn.addEventListener('click', function() {
        const links = videoLinksInput.value.split(/[\n\s]+/).filter(link => link.trim() !== '');
        
        if (links.length === 0) {
            toastr.error('Please enter a video link before clicking the button', 'Error');
            return;
        }

        // Only process the first link
        const originalUrl = links[0].trim();
        const videoInfo = extractVideoInfo(originalUrl);
        if (videoInfo.platform) {
            // Clear existing videos first
            videoPreview.innerHTML = '';
            
            const previewElement = createVideoPreview(videoInfo);
            videoPreview.appendChild(previewElement);
            videoLinksInput.value = '';
            document.querySelector('.initial-state').style.display = 'none';
            
            // Update the hidden inputs
            document.getElementById('videoPlatform').value = videoInfo.platform;
            document.getElementById('videoURL').value = videoInfo.embedUrl;
            document.getElementById('originalVideoURL').value = originalUrl;
            
            toastr.success('Video link added successfully', 'Success');
        } else {
            toastr.error('Invalid video link. Please check your link and try again.', 'Error');
        }
    });
}); 