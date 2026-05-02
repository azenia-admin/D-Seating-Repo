import { useRef } from 'react';
import { Trash2 } from 'lucide-react';
import type { FurnitureItem as FurnitureItemType } from '../types/furniture';

interface FurnitureItemProps {
  item: FurnitureItemType;
  scale: number;
  onDragStart: (item: FurnitureItemType, cursorX: number, cursorY: number) => void;
  onDragEnd: () => void;
  onDelete: (id: string) => void;
  isSelected: boolean;
  showIndividualSelection: boolean;
  isIndividuallySelected: boolean;
  isMultiSelected: boolean;
  onSelect: (id: string, event: React.MouseEvent) => void;
  onDoubleClick?: (id: string) => void;
  isRotatingGroup?: boolean;
  seatLabel?: string;
  /** From parent row/table section (chairs) or table itself. */
  sectionLabel?: string;
}

export default function FurnitureItem({
  item,
  scale,
  onDragStart,
  onDragEnd,
  onDelete,
  isSelected,
  showIndividualSelection,
  isIndividuallySelected,
  isMultiSelected,
  onSelect,
  onDoubleClick,
  isRotatingGroup = false,
  seatLabel,
  sectionLabel,
}: FurnitureItemProps) {
  const pixelWidth = item.width * scale;
  const pixelHeight = item.height * scale;
  const pixelX = item.x * scale;
  const pixelY = item.y * scale;

  const isCircular = (item.type === 'table' && item.width === item.height) || item.type === 'chair';

  const mouseDownPos = useRef<{ x: number; y: number } | null>(null);
  const isDragging = useRef(false);
  const lastClickTime = useRef<number>(0);
  const DOUBLE_CLICK_DELAY = 300;

  const handleMouseDown = (e: React.MouseEvent) => {
    if (isRotatingGroup) return;

    e.preventDefault();
    e.stopPropagation();

    if (isMultiSelected) {
      mouseDownPos.current = { x: e.clientX, y: e.clientY };
      isDragging.current = false;
      return;
    }

    const currentTime = Date.now();
    const timeSinceLastClick = currentTime - lastClickTime.current;

    if (timeSinceLastClick < DOUBLE_CLICK_DELAY && onDoubleClick) {
      onDoubleClick(item.id);
      lastClickTime.current = 0;
    } else if (!isIndividuallySelected) {
      onSelect(item.id, e);
      lastClickTime.current = currentTime;
    } else {
      lastClickTime.current = currentTime;
    }

    mouseDownPos.current = { x: e.clientX, y: e.clientY };
    isDragging.current = false;
  };

  const handleMouseMove = (e: React.MouseEvent) => {
    if (!mouseDownPos.current) return;
    if (isRotatingGroup) return;

    const deltaX = Math.abs(e.clientX - mouseDownPos.current.x);
    const deltaY = Math.abs(e.clientY - mouseDownPos.current.y);

    if (!isDragging.current && (deltaX > 3 || deltaY > 3) && (isSelected || isMultiSelected)) {
      isDragging.current = true;
      onDragStart(item, e.clientX, e.clientY);
    }
  };

  const handleMouseUp = (e: React.MouseEvent) => {
    e.stopPropagation();
    if (isDragging.current) {
      onDragEnd();
    }
    mouseDownPos.current = null;
    isDragging.current = false;
  };

  const handleClick = (e: React.MouseEvent) => {
    e.stopPropagation();
  };

  if (item.type === 'row') {
    return null;
  }

  const fill = typeof item.shape_fill === 'string' && item.shape_fill ? item.shape_fill : '#e2e8f0';
  const stroke = typeof item.shape_stroke === 'string' && item.shape_stroke ? item.shape_stroke : '#64748b';
  const shapeKind = item.shape_kind || 'square';

  if (item.type === 'shape') {
    return (
      <div
        data-furniture-item="true"
        title="Use the panel on the right to change size, background, and border colors."
        className="absolute cursor-move group"
        style={{
          left: `${pixelX}px`,
          top: `${pixelY}px`,
          width: `${pixelWidth}px`,
          height: `${pixelHeight}px`,
          transform: `rotate(${item.rotation}deg)`,
          transformOrigin: 'center center',
          zIndex: 5,
        }}
        onMouseDown={handleMouseDown}
        onMouseMove={handleMouseMove}
        onMouseUp={handleMouseUp}
        onClick={handleClick}
      >
        {isSelected && showIndividualSelection && (
          <>
            <div
              className="absolute inset-0 border-2 border-blue-500 pointer-events-none rounded-md"
              style={{ marginTop: '-2px', marginLeft: '-2px', width: 'calc(100% + 4px)', height: 'calc(100% + 4px)' }}
            />
            <div
              className="absolute left-1/2 -translate-x-1/2 bg-blue-500 rounded-full pointer-events-none"
              style={{ width: '8px', height: '8px', top: '-16px' }}
            />
          </>
        )}
        <div className="w-full h-full flex items-center justify-center pointer-events-none">
          {shapeKind === 'circle' ? (
            <div
              className="h-[92%] w-[92%] rounded-full border-2"
              style={{ backgroundColor: fill, borderColor: stroke }}
            />
          ) : shapeKind === 'triangle' ? (
            <svg viewBox="0 0 100 100" className="h-full w-full overflow-visible" preserveAspectRatio="none">
              <polygon points="50,6 94,94 6,94" fill={fill} stroke={stroke} strokeWidth="3" vectorEffect="non-scaling-stroke" />
            </svg>
          ) : shapeKind === 'rectangle' ? (
            <div
              className="h-[94%] w-[94%] border-2 rounded-md"
              style={{ backgroundColor: fill, borderColor: stroke }}
            />
          ) : (
            <div
              className="h-[94%] w-[94%] border-2 rounded-sm"
              style={{ backgroundColor: fill, borderColor: stroke }}
            />
          )}
        </div>
        {isSelected && showIndividualSelection && (
          <button
            onMouseDown={(e) => e.stopPropagation()}
            onClick={(e) => {
              e.stopPropagation();
              onDelete(item.id);
            }}
            className="absolute -top-2 -right-2 bg-red-500 text-white p-1.5 rounded-full hover:bg-red-600 transition shadow-lg z-10"
            title="Delete (Del)"
          >
            <Trash2 className="w-3.5 h-3.5" />
          </button>
        )}
      </div>
    );
  }

  if (item.type === 'text') {
    const raw = item.text_content;
    const label = typeof raw === 'string' && raw.trim() !== '' ? raw : 'Text';
    const ratio =
      typeof item.text_size_ratio === 'number' && Number.isFinite(item.text_size_ratio)
        ? Math.min(1.4, Math.max(0.15, item.text_size_ratio))
        : 0.55;
    const fontPx = Math.max(8, Math.min(120, pixelHeight * ratio));
    const fg =
      typeof item.text_color === 'string' && /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(item.text_color.trim())
        ? item.text_color.trim()
        : '#0f172a';
    const bgRaw = item.text_background_color;
    const bg =
      typeof bgRaw === 'string' && /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/.test(bgRaw.trim())
        ? bgRaw.trim()
        : null;
    return (
      <div
        data-furniture-item="true"
        className="absolute cursor-move group flex items-center justify-center overflow-hidden rounded-md"
        style={{
          left: `${pixelX}px`,
          top: `${pixelY}px`,
          width: `${pixelWidth}px`,
          height: `${pixelHeight}px`,
          transform: `rotate(${item.rotation}deg)`,
          transformOrigin: 'center center',
          zIndex: 8,
          backgroundColor: bg ?? 'transparent',
        }}
        onMouseDown={handleMouseDown}
        onMouseMove={handleMouseMove}
        onMouseUp={handleMouseUp}
        onClick={handleClick}
      >
        {isSelected && showIndividualSelection && (
          <>
            <div
              className="absolute inset-0 border-2 border-blue-500 pointer-events-none rounded-md"
              style={{ marginTop: '-2px', marginLeft: '-2px', width: 'calc(100% + 4px)', height: 'calc(100% + 4px)' }}
            />
            <div
              className="absolute left-1/2 -translate-x-1/2 bg-blue-500 rounded-full pointer-events-none"
              style={{ width: '8px', height: '8px', top: '-16px' }}
            />
          </>
        )}
        <span
          className="w-full px-1 text-center font-semibold leading-tight line-clamp-4"
          style={{ fontSize: `${fontPx}px`, color: fg }}
        >
          {label}
        </span>
        {isSelected && showIndividualSelection && (
          <button
            onMouseDown={(e) => e.stopPropagation()}
            onClick={(e) => {
              e.stopPropagation();
              onDelete(item.id);
            }}
            className="absolute -top-2 -right-2 bg-red-500 text-white p-1.5 rounded-full hover:bg-red-600 transition shadow-lg z-10"
            title="Delete (Del)"
          >
            <Trash2 className="w-3.5 h-3.5" />
          </button>
        )}
      </div>
    );
  }

  return (
    <div
      data-furniture-item="true"
      className="absolute cursor-move group"
      style={{
        left: `${pixelX}px`,
        top: `${pixelY}px`,
        width: `${pixelWidth}px`,
        height: `${pixelHeight}px`,
        transform: `rotate(${item.rotation}deg)`,
        transformOrigin: 'center center',
        zIndex: 10,
      }}
      onMouseDown={handleMouseDown}
      onMouseMove={handleMouseMove}
      onMouseUp={handleMouseUp}
      onClick={handleClick}
    >
      {isSelected && showIndividualSelection && (
        <>
          <div
            className="absolute inset-0 border-2 border-blue-500 pointer-events-none"
            style={{
              borderRadius: isCircular ? '50%' : '0.5rem',
              marginTop: '-2px',
              marginLeft: '-2px',
              width: 'calc(100% + 4px)',
              height: 'calc(100% + 4px)',
            }}
          />
          <div
            className="absolute left-1/2 -translate-x-1/2 bg-blue-500 rounded-full pointer-events-none"
            style={{
              width: '8px',
              height: '8px',
              top: '-16px',
            }}
          />
        </>
      )}
      <div
        className={`w-full h-full min-h-0 border-2 flex flex-col items-center justify-center gap-0.5 overflow-visible px-0.5 py-0.5 text-center leading-tight transition ${
          isCircular ? 'rounded-full' : 'rounded-lg'
        } ${
          item.type === 'table'
            ? 'bg-amber-100 border-amber-400 text-amber-800'
            : 'bg-sky-100 border-sky-400 text-sky-800'
        }`}
      >
        {item.type === 'table' && sectionLabel ? (
          <span
            className={`line-clamp-2 w-full max-w-[95%] text-[10px] font-bold leading-tight ${
              item.type === 'table' ? 'text-amber-950' : 'text-sky-950'
            }`}
            title={sectionLabel}
          >
            {sectionLabel}
          </span>
        ) : null}
        <span className="text-xs font-medium shrink-0">
          {item.type === 'table' ? 'Table' : (seatLabel || '')}
        </span>
      </div>
      {isSelected && showIndividualSelection && (
        <button
          onMouseDown={(e) => e.stopPropagation()}
          onClick={(e) => {
            e.stopPropagation();
            onDelete(item.id);
          }}
          className="absolute -top-2 -right-2 bg-red-500 text-white p-1.5 rounded-full hover:bg-red-600 transition shadow-lg z-10"
          title="Delete (Del)"
        >
          <Trash2 className="w-3.5 h-3.5" />
        </button>
      )}
    </div>
  );
}
