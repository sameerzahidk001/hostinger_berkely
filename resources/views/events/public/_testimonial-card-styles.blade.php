<style>
    .events-story-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 18px;
    }
    @media (min-width: 768px) {
        .events-story-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .events-story-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .events-story-card {
        background: #fff;
        border: 1px solid #e6e1dc;
        border-radius: 16px;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.10);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        min-height: 100%;
    }
    .events-story-card-accent {
        height: 6px;
        background: linear-gradient(90deg, #000435 0%, #c9a227 100%);
    }
    .events-story-card-head {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 16px 16px 0;
    }
    .events-story-card-photo {
        width: 72px;
        height: 72px;
        object-fit: cover;
        border-radius: 999px;
        flex: 0 0 72px;
        background: #e5e7eb;
        border: 2px solid #c9a227;
    }
    .events-story-card-meta { min-width: 0; flex: 1; }
    .events-story-card-meta h3 {
        margin: 0;
        color: #000435;
        font-size: 20px;
        line-height: 24px;
        font-weight: 700;
    }
    .events-story-card-meta .place,
    .events-story-card-meta .date {
        margin: 3px 0 0;
        font-size: 13px;
        line-height: 1.35;
    }
    .events-story-card-meta .place { color: #4b5563; }
    .events-story-card-meta .event-name {
        margin: 6px 0 0;
        color: #1c5fb8;
        font-size: 13px;
        line-height: 1.4;
        font-weight: 700;
        text-decoration: underline;
        display: inline-block;
    }
    .events-story-card-meta .event-name:hover { color: #000435; }
    .events-story-card-rating { margin-top: 6px; }
    .events-story-card-rating .fa-star { color: #d1d5db; font-size: 14px; }
    .events-story-card-rating .fa-star.is-on { color: #e0b84a; }
    .events-story-card-meta .date { color: #9ca3af; }
    .events-story-card-text {
        margin: 14px 16px 18px;
        padding: 12px 14px;
        background: #f7f5f2;
        border-radius: 12px;
        color: #1f2937;
        font-size: 15px;
        line-height: 1.5;
        white-space: pre-line;
        flex: 1;
    }
</style>
